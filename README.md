# Symfony Value Object Demo

Демонстрационный проект, показывающий полный цикл работы библиотеки `zem-er-1001/symfony-value-object`: сериализация входящих данных в ValueObject и сохранение их в базу данных через Doctrine.

## Запуск проекта

### Требования

- Docker и Docker Compose
- Или: PHP >= 8.5 с расширениями `mbstring`, `intl`, `pdo_sqlite`, а также [Symfony CLI](https://symfony.com/download)

### Быстрый старт через Docker

Проект содержит готовое окружение в директории `docker/`. Все команды выполняются через [Taskfile](https://taskfile.dev):

```bash
# Собрать Docker-образ
task build

# Установить Composer-зависимости
task install

# Поднять контейнер в фоне (Symfony web server на порту 8998)
task up

# Применить миграции и создать схему БД
task console -- migration:migrate

# Запустить тесты
task test

# Открыть bash внутри контейнера
task bash

# Остановить контейнеры
task down
```

Контейнер запускает `symfony server:start --no-tls --allow-all-ip` на порту, указанном в `docker/.env` (по умолчанию `8998`). Порт можно изменить:

```bash
# docker/.env
APP_PORT=8998
```

### Запуск без Docker

```bash
composer install
symfony serve -d
```

### База данных

По умолчанию используется SQLite (`var/data_dev.db`). Файл создается автоматически при первой записи. Для использования PostgreSQL или MySQL укажите свой `DATABASE_URL` в `.env.local`:

```bash
# .env.local
DATABASE_URL="postgresql://app:!ChangeMe!@127.0.0.1:5432/app?serverVersion=16&charset=utf8"
```

### Пример запроса

Создание заказа (валидный payload):

```bash
curl -X POST http://localhost:8998/api/orders \
  -H "Content-Type: application/json" \
  -d '{
    "order_number": "ORD-2026-000123",
    "placed_at": "2026-12-20 14:03:11",
    "promised_at": "2026-12-21 10:00:00",
    "total": {"amount": 4990, "currency": "RUB"},
    "customer": {
        "email": "ivan@example.com",
        "emails": ["ivan@example.com", "i.ivanov@mail.ru"],
        "phones": ["+7 900 123-45-67"],
        "comment": "Позвонить за 15 минут"
    },
    "delivery": {
        "type": 2,
        "status": "new",
        "attempts": 1,
        "address": {
            "city": "Казань",
            "street": "Баумана 12",
            "geo": {"lat": 55.79, "lon": 49.11}
        }
    },
    "items": [
        {"sku": "A-100", "title": "Кофе", "quantity": 2, "price": 350}
    ],
    "tags": ["urgent", "gift"]
  }'
```

## Архитектура проекта

Проект построен как Symfony 8.2 приложение с доменной моделью, где все поля сущности `Order` являются ValueObject из библиотеки.

```
src/
  Domain/
    ValueObject/   -- ValueObject-классы (Email, Money, Tags, PlacedAt и т.д.)
    Enum/          -- BackedEnum с трейтами библиотеки (DeliveryType, OrderStatus)
  DTO/             -- Объекты запросов (OrderRequest, Customer, Delivery, Address, OrderItem)
  Entity/          -- Doctrine-сущности (Order)
  Controller/      -- HTTP-контроллеры (OrderController)
  Repository/      -- Репозитории (OrderRepository)
config/
  bundles.php      -- Регистрация бандлов библиотеки
  services.yaml    -- Регистрация ValueObject как сервисов для автоконфигурации
  packages/
    doctrine.yaml  -- Настройка Doctrine DBAL/ORM
    serializer.yaml -- Настройка Symfony Serializer
```

## Ключевые настройки

### 1. Регистрация бандлов (`config/bundles.php`)

Проект подключает два бандла библиотеки:

```php
ZemEr1001\ValueObject\DoctrineValueObjectBundle\DoctrineValueObjectBundle::class => ['all' => true],
ZemEr1001\ValueObject\Normalizer\NormalizerBundle::class => ['all' => true],
```

- `DoctrineValueObjectBundle` -- регистрирует ValueObject как типы Doctrine DBAL, обеспечивает сохранение/чтение из БД.
- `NormalizerBundle` -- регистрирует нормализаторы Symfony Serializer, обеспечивает сериализацию/десериализацию JSON.

### 2. Регистрация ValueObject как сервисов (`config/services.yaml`)

ValueObject-классы должны быть зарегистрированы как сервисы, чтобы бандл мог обнаружить атрибут `#[DoctrineType]` через автоконфигурацию:

```yaml
App\Domain\ValueObject\:
    resource: '../src/Domain/ValueObject/'
    autoconfigure: true
    autowire: false
```

Контейнер никогда не инстанцирует эти сервисы. Регистрация нужна только для того, чтобы Symfony добавил тег `doctrine_value_object.type` к сервисам с атрибутом `#[DoctrineType]`.

### 3. Атрибут `#[DoctrineType]` на ValueObject-классах

Каждый ValueObject, который должен сохраняться в БД, помечается атрибутом:

```php
#[DoctrineType]
final readonly class Email extends NonEmptyString {}

#[DoctrineType(dbType: DbType::Jsonb)]
final readonly class Money implements CreateFrom, TryCreateFrom, ConvertToScalar, JsonSerializable {}

#[DoctrineType(dbType: DbType::DateTimeUtc)]
final readonly class PlacedAt extends AbstractDateTime {}

#[DoctrineType(dbType: DbType::SmallInt)]
final readonly class Quantity extends UnsignedInteger {}
```

Параметры атрибута:
- `name` -- имя Doctrine-типа. По умолчанию используется FQCN класса.
- `dbType` -- тип колонки в БД. Если не указан, определяется по возвращаемому типу метода `toScalar()`.

### 4. Использование в Doctrine-сущности (`src/Entity/Order.php`)

Поля сущности типизируются классами ValueObject, а Doctrine использует FQCN как имя типа:

```php
#[ORM\Column(type: OrderNumber::class)]
public private(set) OrderNumber $orderNumber;

#[ORM\Column(type: Money::class)]
public private(set) Money $total;

#[ORM\Column(type: PlacedAt::class)]
public private(set) PlacedAt $placedAt;

#[ORM\Column(type: Tags::class)]
public private(set) Tags $tags;
```

## Процесс сериализации (HTTP JSON -> DTO с ValueObject)

Когда приходит POST-запрос на `/api/orders`, контроллер `OrderController` использует Symfony Serializer для десериализации JSON в DTO `OrderRequest`:

```php
$dto = $this->serializer->deserialize($request->getContent(), OrderRequest::class, 'json');
```

### Какую роль играют нормализаторы

`NormalizerBundle` регистрирует пять нормализаторов с приоритетами. Symfony Serializer перебирает их по убыванию приоритета и выбирает первый подходящий:

| Нормализатор | Приоритет | Какие типы обрабатывает |
|---|---|---|
| `DateTimeNormalizer` | 100 | `AbstractDateTime` (PlacedAt, PromisedAt) |
| `EnumNormalizer` | 100 | `BackedEnum`, `EnumCreateFromMixed` (DeliveryType, OrderStatus) |
| `TypedListNormalizer` | 100 | `TypedListInterface` (OrderItems) |
| `ListNormalizer` | 50 | `ListToScalarArray` / `ListCreateFromArray` (Tags, Emails, Phones) |
| `CommonNormalizer` | -100 | `ConvertToScalar`, `Stringable`, `CreateFrom` (Email, Money, City, Quantity и т.д.) |

### Пример десериализации Email

1. Symfony Serializer видит, что поле `Customer::$email` имеет тип `App\Domain\ValueObject\Email`.
2. `CommonNormalizer` (приоритет -100) определяет, что `Email` реализует `CreateFrom`, и вызывает `Email::from('user@example.com')`.
3. Метод `Email::from()` наследуется от `NonEmptyString::from()`, который перебирает валидаторы (непустая строка + формат email через `filter_var`).
4. Если валидация проходит, возвращается экземпляр `Email`. Если нет -- выбрасывается `ValueObjectCreateException`.

### Пример десериализации Money

1. Serializer видит поле типа `Money`.
2. `CommonNormalizer` вызывает `Money::from(['amount' => 5000, 'currency' => 'RUB'])`.
3. Метод `Money::from()` проверяет структуру массива, валидирует неотрицательность суммы и формат валюты.

### Пример десериализации Tags (список)

1. Serializer видит поле типа `Tags`.
2. `ListNormalizer` (приоритет 50) определяет, что `Tags` реализует `ListCreateFromArray`, и вызывает `Tags::fromArray(['sale', 'urgent'])`.
3. Метод `AbstractList::fromArray()` для каждого элемента вызывает `Tag::from()`, который проверяет через валидаторы `NonEmptyString`.

### Пример десериализации PlacedAt (дата)

1. Serializer видит поле типа `PlacedAt`.
2. `DateTimeNormalizer` (приоритет 100) определяет, что `PlacedAt` наследуется от `AbstractDateTime`.
3. Нормализатор парсит строку `"2025-01-15 10:30:00"` через `DateTimeImmutable::createFromFormat()`, затем вызывает `PlacedAt::tryFrom()`.

### Пример десериализации DeliveryType (enum)

1. Serializer видит поле типа `DeliveryType`.
2. `EnumNormalizer` (приоритет 100) определяет, что enum реализует `EnumCreateFromMixed`.
3. Вызывается `DeliveryType::fromMixed(1)`, который через трейт `IntBackedEnumTrait` находит кейс `Courier`.

### Ошибки валидации

При невалидных данных `ValueObjectCreateException` содержит:
- `message` -- сообщение на английском (для логов);
- `description` -- сообщение на русском (для пользователя);
- `fieldName` -- доменное имя поля (через константу `DOMAIN_NAME`);
- `value` -- невалидное значение.

Контроллер перехватывает это исключение и возвращает HTTP 422 с деталями ошибки.

## Процесс сохранения в БД (ValueObject -> Doctrine DBAL)

### Регистрация типов Doctrine

При сборке контейнера происходит следующее:

1. **Автоконфигурация**: Symfony находит все сервисы из `App\Domain\ValueObject\` с атрибутом `#[DoctrineType]` и добавляет тег `doctrine_value_object.type` с параметрами `name` и `db_type`.

2. **Compiler pass** `RegisterDoctrineTypesPass`: собирает все сервисы с этим тегом, через `TypeResolver` определяет, какой класс Doctrine-типа использовать (по реализуемым интерфейсам), и сохраняет описание в параметр контейнера `doctrine_value_object.types`.

3. **Boot бандла**: для каждого типа создает экземпляр Doctrine-типа (`ValueObjectType`, `ListValueObjectType` или `DateTimeValueObjectType`) и регистрирует его в `Type::getTypeRegistry()`.

### Как TypeResolver выбирает класс Doctrine-типа

TypeResolver перебирает правила по убыванию приоритета:

| Приоритет | Условие (интерфейсы) | Doctrine-тип |
|---|---|---|
| 20 | `DateTryCreateFrom*` + `DateConvertTo*` | `DateTimeValueObjectType` |
| 10 | `ListCreateFromArray` + `ListToScalarArray` | `ListValueObjectType` |
| 0 | `CreateFrom` + `ConvertToScalar` | `ValueObjectType` |

Примеры из проекта:
- `Email` (NonEmptyString -> CreateFrom + ConvertToScalar) -> `ValueObjectType`
- `Tags` (AbstractList -> ListCreateFromArray + ListToScalarArray) -> `ListValueObjectType`
- `PlacedAt` (AbstractDateTime -> DateTryCreateFrom* + DateConvertTo*) -> `DateTimeValueObjectType`

### Запись в БД (convertToDatabaseValue)

Когда Doctrine сохраняет сущность `Order`, для каждого поля с типом ValueObject вызывается соответствующий Doctrine-тип:

**ValueObjectType** (Email, Money, City, Quantity, Price и т.д.):
1. Вызывается `$valueObject->toScalar()` -- получает скалярное значение (строку, число или массив).
2. Скалярное значение передается во "внутренний" тип Doctrine DBAL (определенный по `dbType` или по типу возврата `toScalar()`).
3. Внутренний тип генерирует SQL-значение для записи в колонку.

Пример для `Email`: `toScalar()` возвращает `"user@example.com"`, внутренний тип `string` записывает это в VARCHAR.

Пример для `Money`: `toScalar()` возвращает `['amount' => 5000, 'currency' => 'RUB']`, внутренний тип `jsonb` сериализует массив в JSONB.

Пример для `Quantity`: `toScalar()` возвращает `3`, внутренний тип `smallint` записывает SMALLINT.

**ListValueObjectType** (Tags, Emails, Phones):
1. Вызывается `$list->toScalarArray()` -- получает массив скаляров.
2. Массив передается во внутренний тип (по умолчанию `json`), который сериализует его в JSON-строку.

Пример для `Tags`: `toScalarArray()` возвращает `['sale', 'urgent']`, тип `json` записывает `["sale","urgent"]`.

**DateTimeValueObjectType** (PlacedAt, PromisedAt):
1. Вызывается `$dateTimeVO->toDateTime()` -- получает `DateTimeImmutable`.
2. Значение передается во внутренний тип даты (по умолчанию `datetimetz_immutable`), который форматирует его в строку по формату платформы.

### Чтение из БД (convertToPHPValue)

При загрузке сущности из БД:

**ValueObjectType**:
1. Внутренний тип Doctrine DBAL преобразует значение из БД в PHP-тип (строка, число, массив).
2. Вызывается `ValueObjectClass::from($convertedValue)`, который валидирует и создает ValueObject.

**ListValueObjectType**:
1. Внутренний тип (json) декодирует JSON-строку в массив.
2. Вызывается `ValueObjectClass::fromArray($array)`, который создает список с валидацией каждого элемента.

**DateTimeValueObjectType**:
1. Внутренний тип преобразует значение из БД в `DateTimeImmutable`.
2. Вызывается `tryFromDateTime()`, `tryFromString()` или `tryFromTimestamp()` для создания ValueObject-даты.

### OrderItems (TypedList)

`OrderItems` наследуется от `AbstractTypedList` и не имеет атрибута `#[DoctrineType]`. Это типизированная коллекция объектов DTO (`OrderItem`), которая не маппится напрямую в колонку. Вместо этого в сущности `Order` используется JSON-колонка `itemsAsArray`, а геттер/сеттер `items` конвертирует между массивом и коллекцией:

```php
#[ORM\Column(type: Types::JSON)]
public private(set) array $itemsAsArray = [];

public OrderItems $items {
    get => OrderItems::fromArray($this->itemsAsArray);
    set => $this->itemsAsArray = $items->toArray();
}
```

## Валидация ValueObject

Каждый ValueObject определяет валидаторы через переопределение метода `validators()`:

```php
// Email.php
public static function validators(): iterable
{
    yield from parent::validators(); // непустая строка
    yield 'email format' => new Validator(
        message: 'MUST BE a valid email address.',
        description: 'должно быть корректным email-адресом.',
        validator: fn (mixed $value) => filter_var(trim((string) $value), FILTER_VALIDATE_EMAIL) !== false,
    );
}
```

Валидаторы выполняются в `from()` до создания объекта. Если хотя бы один не проходит -- выбрасывается `ValueObjectCreateException`.

## Базовые типы библиотеки, используемые в проекте

| Абстрактный класс | ValueObject-наследники | Хранение в БД |
|---|---|---|
| `NonEmptyString` | Email, Phone, City, Street | VARCHAR (string) |
| `LengthLimitString` | OrderNumber, Comment, Sku, Title | VARCHAR с ограничением длины |
| `UnsignedInteger` | Quantity, Price | SMALLINT / BIGINT |
| `AbstractDateTime` | PlacedAt, PromisedAt | DATETIME (UTC) |
| `AbstractList` | Tags, Emails, Phones | JSON (массив скаляров) |
| `AbstractTypedList` | OrderItems | Не маппится (через JSON-колонку вручную) |
| Кастомные (CreateFrom + ConvertToScalar) | Money, GeoPoint | JSONB |

## Отладка

Для просмотра маппинга ValueObject на Doctrine-типы:

```bash
bin/console debug:value-object:types
```

Выводит таблицу: имя типа, класс ValueObject, класс Doctrine Type.
