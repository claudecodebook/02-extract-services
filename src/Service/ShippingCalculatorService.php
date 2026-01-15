<?php

namespace App\Service;

/**
 * FASE 02: ShippingCalculatorService
 *
 * ✅ MEJORA: Extrae el cálculo de envíos del Controller
 *
 * ANTES (Controller):
 * - If/else anidados en líneas 168-195
 * - 6 combinaciones hardcoded (país + tipo)
 * - Difícil de leer y mantener
 *
 * DESPUÉS (Service):
 * - Responsabilidad única: calcular costos de envío
 * - Lógica más clara y organizada
 * - Testeable de forma aislada
 *
 * NOTA: Por ahora mantiene los valores hardcoded para que los tests sigan pasando.
 * En Fase 03 se implementará Strategy Pattern para mayor flexibilidad.
 */
class ShippingCalculatorService
{
    // Países europeos (además de España)
    private const EUROPEAN_COUNTRIES = ['FR', 'PT', 'IT', 'DE', 'BE', 'NL'];

    // Costos de envío España
    private const SPAIN_STANDARD = 5.00;
    private const SPAIN_EXPRESS = 15.00;

    // Costos de envío Europa
    private const EUROPE_STANDARD = 10.00;
    private const EUROPE_EXPRESS = 25.00;

    // Costos de envío Internacional
    private const INTERNATIONAL_STANDARD = 25.00;
    private const INTERNATIONAL_EXPRESS = 50.00;

    /**
     * Calcula el costo de envío basado en país y tipo
     *
     * @param string $country Código del país (ES, FR, US, etc.)
     * @param string $shippingType Tipo de envío: 'standard' o 'express'
     * @return float Costo del envío
     * @throws \InvalidArgumentException Si el tipo de envío no es válido
     */
    public function calculate(string $country, string $shippingType): float
    {
        // Validar tipo de envío
        if (!in_array($shippingType, ['standard', 'express'])) {
            throw new \RuntimeException(
                "Invalid shipping_type. Use: standard or express"
            );
        }

        // Determinar región
        if ($country === 'ES') {
            return $this->calculateSpainShipping($shippingType);
        }

        if (in_array($country, self::EUROPEAN_COUNTRIES)) {
            return $this->calculateEuropeShipping($shippingType);
        }

        return $this->calculateInternationalShipping($shippingType);
    }

    /**
     * Calcula envío para España
     */
    private function calculateSpainShipping(string $shippingType): float
    {
        return $shippingType === 'standard'
            ? self::SPAIN_STANDARD
            : self::SPAIN_EXPRESS;
    }

    /**
     * Calcula envío para Europa (excepto España)
     */
    private function calculateEuropeShipping(string $shippingType): float
    {
        return $shippingType === 'standard'
            ? self::EUROPE_STANDARD
            : self::EUROPE_EXPRESS;
    }

    /**
     * Calcula envío internacional (fuera de Europa)
     */
    private function calculateInternationalShipping(string $shippingType): float
    {
        return $shippingType === 'standard'
            ? self::INTERNATIONAL_STANDARD
            : self::INTERNATIONAL_EXPRESS;
    }

    /**
     * Verifica si un tipo de envío es válido
     *
     * @param string $shippingType Tipo a verificar
     * @return bool True si es válido
     */
    public function isValidShippingType(string $shippingType): bool
    {
        return in_array($shippingType, ['standard', 'express']);
    }
}
