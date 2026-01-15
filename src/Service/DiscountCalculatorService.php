<?php

namespace App\Service;

/**
 * FASE 02: DiscountCalculatorService
 *
 * ✅ MEJORA: Extrae el cálculo de descuentos del Controller
 *
 * ANTES (Controller):
 * - Lógica de descuento en líneas 147-151
 * - 10% hardcoded si > 10 items
 * - Mezclado con cálculo de subtotal
 *
 * DESPUÉS (Service):
 * - Responsabilidad única: calcular descuentos
 * - Testeable de forma aislada
 * - Fácil de modificar reglas de descuento
 *
 * NOTA: Por ahora mantiene la regla hardcoded (10% si > 10 items).
 * En futuras fases se podría hacer configurable o usar Strategy Pattern.
 */
class DiscountCalculatorService
{
    /**
     * Umbral mínimo de items para aplicar descuento
     */
    private const VOLUME_DISCOUNT_THRESHOLD = 10;

    /**
     * Porcentaje de descuento por volumen (10%)
     */
    private const VOLUME_DISCOUNT_RATE = 0.10;

    /**
     * Calcula el descuento por volumen basado en cantidad de items
     *
     * @param float $subtotal Subtotal antes del descuento
     * @param int $totalItems Cantidad total de items en el pedido
     * @return float Monto del descuento a aplicar (0 si no aplica)
     */
    public function calculateVolumeDiscount(float $subtotal, int $totalItems): float
    {
        // Si no supera el umbral, no hay descuento
        if ($totalItems <= self::VOLUME_DISCOUNT_THRESHOLD) {
            return 0;
        }

        // Calcular descuento del 10%
        return $subtotal * self::VOLUME_DISCOUNT_RATE;
    }

    /**
     * Calcula el subtotal después de aplicar descuentos
     *
     * @param float $subtotal Subtotal original
     * @param int $totalItems Cantidad total de items
     * @return float Subtotal después del descuento
     */
    public function applyDiscount(float $subtotal, int $totalItems): float
    {
        $discount = $this->calculateVolumeDiscount($subtotal, $totalItems);
        return $subtotal - $discount;
    }

    /**
     * Verifica si se debe aplicar descuento por volumen
     *
     * @param int $totalItems Cantidad total de items
     * @return bool True si aplica descuento
     */
    public function shouldApplyVolumeDiscount(int $totalItems): bool
    {
        return $totalItems > self::VOLUME_DISCOUNT_THRESHOLD;
    }

    /**
     * Obtiene el umbral para descuento por volumen
     *
     * @return int Cantidad mínima de items
     */
    public function getVolumeDiscountThreshold(): int
    {
        return self::VOLUME_DISCOUNT_THRESHOLD;
    }

    /**
     * Obtiene la tasa de descuento por volumen
     *
     * @return float Tasa de descuento (0.10 = 10%)
     */
    public function getVolumeDiscountRate(): float
    {
        return self::VOLUME_DISCOUNT_RATE;
    }
}
