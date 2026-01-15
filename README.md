# 📋 Fase 02: Extraer Services

## 🎯 Objetivo de esta Fase

Refactorizar el controller monolítico extrayendo la lógica de negocio a **Services especializados**, manteniendo todos los tests pasando.

**Principio aplicado:** Single Responsibility Principle (SRP)

---

## ✅ Qué se añadió en esta Fase

### 📊 Resumen de Cambios

| Aspecto | Fase 01 | Fase 02 | Diferencia |
|---------|---------|---------|------------|
| **Services creados** | 0 | 5 | +5 services |
| **Líneas Controller** | ~430 | ~200 | -53% |
| **Responsabilidades Controller** | 10+ | 1 | SRP cumplido |
| **Testabilidad** | Baja | Alta | Services aislados |
| **Archivos nuevos** | - | 5 | Service layer completo |
| **Archivos modificados** | - | 1 | OrderController.php |
| **Tests pasando** | 27/27 | 27/27 | ✅ Sin romper nada |

---

## 📁 Archivos Creados (5 Services)

### 1. **TaxCalculatorService.php**
`src/Service/TaxCalculatorService.php`

**Responsabilidad:** Calcular impuestos (IVA)

**Métodos:**
- `calculate(float $subtotal): float` - Calcula 21% IVA
- `getTaxRate(): float` - Obtiene tasa de impuesto

**Extrae:** Líneas 161-165 del OrderController legacy

---

### 2. **ShippingCalculatorService.php**
`src/Service/ShippingCalculatorService.php`

**Responsabilidad:** Calcular costos de envío

**Métodos:**
- `calculate(string $country, string $shippingType): float`
- `isValidShippingType(string $shippingType): bool`

**Lógica:**
- España: Standard 5€, Express 15€
- Europa: Standard 10€, Express 25€
- Internacional: Standard 25€, Express 50€

**Extrae:** Líneas 168-195 del OrderController legacy (if/else anidados)

---

### 3. **DiscountCalculatorService.php**
`src/Service/DiscountCalculatorService.php`

**Responsabilidad:** Calcular descuentos por volumen

**Métodos:**
- `calculateVolumeDiscount(float $subtotal, int $totalItems): float`
- `applyDiscount(float $subtotal, int $totalItems): float`
- `shouldApplyVolumeDiscount(int $totalItems): bool`

**Lógica:**
- Si items > 10 → Aplicar 10% descuento
- Sino → Sin descuento

**Extrae:** Líneas 147-151 del OrderController legacy

---

### 4. **StockService.php**
`src/Service/StockService.php`

**Responsabilidad:** Gestionar inventario (reservar/restaurar stock)

**Métodos:**
- `hasStock(Product $product, int $quantity): bool`
- `reserve(Product $product, int $quantity): void`
- `restore(Product $product, int $quantity): void`
- `reserveMultiple(array $items): void`

**Extrae:** Líneas 106-113 (validación) y 131-134 (actualización) del OrderController legacy

---

### 5. **OrderService.php** (Orquestador)
`src/Service/OrderService.php`

**Responsabilidad:** Orquestar la creación y gestión de pedidos

**Métodos:**
- `createOrder(User $user, array $itemsData, string $shippingType): Order`
- `cancelOrder(Order $order): void`
- `getOrder(int $orderId): ?Order`

**Coordina:**
- TaxCalculatorService
- ShippingCalculatorService
- DiscountCalculatorService
- StockService

**Extrae:** Toda la lógica de creación de pedidos (líneas 58-209 del Controller legacy)

---

## 📝 Archivo Modificado

### **OrderController.php**
`src/Controller/OrderController.php`

**ANTES (Fase 01):**
- ~430 líneas
- 10+ responsabilidades
- Toda la lógica de negocio
- Imposible de testear aisladamente

**DESPUÉS (Fase 02):**
- ~200 líneas (-53%)
- 1 responsabilidad (manejar HTTP)
- Delega a OrderService
- Código limpio y mantenible

**Cambios específicos:**

1. ✅ **Constructor mejorado:**
   ```php
   // ANTES
   public function __construct(EntityManagerInterface $entityManager)

   // DESPUÉS
   public function __construct(
       EntityManagerInterface $entityManager,
       OrderService $orderService
   )
   ```

2. ✅ **createOrder() simplificado:**
   - De ~150 líneas a ~40 líneas
   - Delega a `$this->orderService->createOrder()`
   - Solo maneja validación HTTP y respuesta

3. ✅ **getOrder() simplificado:**
   - Delega a `$this->orderService->getOrder()`
   - Formatea respuesta con método privado

4. ✅ **cancelOrder() simplificado:**
   - Delega a `$this->orderService->cancelOrder()`
   - Manejo de errores limpio

5. ✅ **Nuevo método formatOrderResponse():**
   - Elimina código duplicado (antes repetido 3 veces)
   - DRY principle aplicado

---

## 📈 Comparación Detallada

### Antes vs Después

#### OrderController.php

```
MÉTRICA                      ANTES    DESPUÉS   MEJORA
─────────────────────────────────────────────────────────
Líneas de código             ~430     ~200      -53%
Complejidad ciclomática      Alta     Baja      ↓↓↓
Responsabilidades            10+      1         SRP ✅
Código duplicado             3x       0x        Eliminado
Lógica de negocio            100%     0%        En Services
Testabilidad                 Baja     Alta      ↑↑↑
Mantenibilidad               Baja     Alta      ↑↑↑
```

#### Estructura del Proyecto

```
ANTES (Fase 01):
src/
├── Controller/
│   └── OrderController.php (430 líneas monolíticas)
└── Entity/
    └── ...

DESPUÉS (Fase 02):
src/
├── Controller/
│   └── OrderController.php (200 líneas limpias)
├── Service/                           ← NUEVO
│   ├── TaxCalculatorService.php
│   ├── ShippingCalculatorService.php
│   ├── DiscountCalculatorService.php
│   ├── StockService.php
│   └── OrderService.php
└── Entity/
    └── ...
```

---

## 🎯 Beneficios Obtenidos

### 1. **Separación de Responsabilidades** ✅
Cada service tiene una responsabilidad única:
- **TaxCalculatorService**: Solo calcula impuestos
- **ShippingCalculatorService**: Solo calcula envíos
- **DiscountCalculatorService**: Solo calcula descuentos
- **StockService**: Solo gestiona inventario
- **OrderService**: Solo orquesta pedidos
- **OrderController**: Solo maneja HTTP

### 2. **Testabilidad** ✅
Ahora se puede testear cada service de forma aislada:
```php
// Ejemplo: Testear TaxCalculatorService sin controller
$taxCalculator = new TaxCalculatorService();
$tax = $taxCalculator->calculate(100.00);
assertEquals(21.00, $tax); // 21% de 100€
```

### 3. **Reutilización** ✅
Los services se pueden usar en otros contextos:
- Comandos de consola
- Jobs/Workers
- Otros controllers
- APIs diferentes

### 4. **Mantenibilidad** ✅
Cambios futuros son más fáciles:
- ¿Cambiar tasa de IVA? → Solo modificar TaxCalculatorService
- ¿Nuevas reglas de envío? → Solo modificar ShippingCalculatorService
- ¿Otros descuentos? → Solo modificar DiscountCalculatorService

### 5. **Red de Seguridad Funcionó** ✅
**Los 27 tests de Fase 01 siguen pasando sin cambios:**
- ✅ Tests de envío (6 tests)
- ✅ Tests de impuestos (3 tests)
- ✅ Tests de descuentos (4 tests)
- ✅ Tests de validaciones (4 tests)
- ✅ Tests de cálculo total (3 tests)
- ✅ Tests básicos (7 tests)

**Esto demuestra que la refactorización fue exitosa: cambió la estructura interna sin cambiar el comportamiento.**

---

## 🚀 Cómo Ejecutar los Tests

### Todos los tests deben seguir pasando

```bash
cd 02-extract-services
php bin/phpunit
```

**Salida esperada:**
```
OK (27 tests, 63 assertions)
```

### Con detalles
```bash
php bin/phpunit --testdox
```

---

## 💡 Qué se Mantuvo Igual (Intencionalmente)

Aunque refactorizamos, **mantuvimos** algunos problemas para siguientes fases:

### 1. **Valores Hardcoded**
Todavía están presentes, pero ahora **aislados en constantes**:
```php
// TaxCalculatorService.php
private const DEFAULT_TAX_RATE = 0.21; // 21%

// ShippingCalculatorService.php
private const SPAIN_STANDARD = 5.00;
private const SPAIN_EXPRESS = 15.00;

// DiscountCalculatorService.php
private const VOLUME_DISCOUNT_THRESHOLD = 10;
private const VOLUME_DISCOUNT_RATE = 0.10;
```

**Por qué:** Facilita cambiar en Fase 03 con Strategy Pattern

### 2. **Validaciones Manuales**
Todavía en el controller:
```php
if (!isset($data['user_id'])) { ... }
```

**Por qué:** En Fase 04 implementaremos DTOs con Symfony Validator

### 3. **Queries Directas**
Todavía usando `$entityManager->getRepository()`:
```php
$user = $this->entityManager->getRepository(User::class)->find($data['user_id']);
```

**Por qué:** En Fase 03 implementaremos Repository Pattern apropiado

---

## 📚 Patrones Aplicados

### ✅ Single Responsibility Principle (SRP)
Cada clase tiene una sola razón para cambiar:
- TaxCalculatorService → Cambia si cambian reglas de impuestos
- ShippingCalculatorService → Cambia si cambian reglas de envío
- OrderController → Cambia si cambia API HTTP

### ✅ Dependency Injection
Los services se inyectan vía constructor:
```php
public function __construct(
    private EntityManagerInterface $entityManager,
    private TaxCalculatorService $taxCalculator,
    private ShippingCalculatorService $shippingCalculator,
    private DiscountCalculatorService $discountCalculator,
    private StockService $stockService
) {}
```

### ✅ Orchestration Pattern
OrderService coordina múltiples services:
```php
public function createOrder(...) {
    // Orquesta:
    $subtotal = ...;
    $subtotal = $this->discountCalculator->applyDiscount(...);
    $tax = $this->taxCalculator->calculate(...);
    $shipping = $this->shippingCalculator->calculate(...);
    $this->stockService->reserve(...);
    return $order;
}
```

### ✅ DRY Principle
Eliminado código duplicado con `formatOrderResponse()`

---

## 🎓 Lecciones Aprendidas

### 1. **Los Tests de Caracterización Funcionan**
Sin los 27 tests de Fase 01, refactorizar hubiera sido arriesgado. Los tests garantizaron que no rompimos nada.

### 2. **Refactorizar en Pasos Pequeños**
No intentamos resolver todo a la vez:
- ✅ Fase 02: Extraer services
- ⏳ Fase 03: Strategy Pattern
- ⏳ Fase 04: Clean Architecture

### 3. **El Código Limpio es Más Fácil de Mantener**
El controller pasó de ser incomprensible a ser claro y directo.

---

## 🎯 Próximos Pasos (Fase 03)

En la siguiente fase aplicaremos **patrones de diseño avanzados**:

### 1. **Strategy Pattern**
Para hacer flexibles:
- Cálculo de envío (diferentes estrategias por región)
- Cálculo de descuentos (diferentes estrategias)

### 2. **Repository Pattern**
Reemplazar queries directas con repositories dedicados

### 3. **Observer Pattern**
Para eventos: OrderCreated, OrderCancelled, etc.

---

## 📊 Estadísticas Finales

```
Archivos creados:     5 Services
Archivos modificados: 1 Controller
Líneas añadidas:      ~400 (Services)
Líneas eliminadas:    ~230 (Controller)
Líneas netas:         +170
Tests pasando:        27/27 ✅
Tiempo refactor:      ~30 minutos (con tests)
```

---

## 📖 Autor

Este proyecto es parte del libro **"Claude Code para desarrolladores"** y está diseñado con fines educativos.

## 🌐 Web

[www.claudecode.es](https://www.claudecode.es)