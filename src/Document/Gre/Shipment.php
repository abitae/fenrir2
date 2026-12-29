<?php

declare(strict_types=1);

namespace Open9\Cpe\Document\Gre;

use DateTimeImmutable;
use Open9\Cpe\Core\Exception\InvalidValue;
use Open9\Cpe\Document\Common\Party;

final readonly class Shipment
{
    /**
     * @param list<Vehicle> $secondaryVehicles
     * @param list<Driver> $secondaryDrivers
     * @param list<string> $specialInstructions
     */
    public function __construct(
        private TransportLocation $departure,
        private TransportLocation $arrival,
        private Weight $grossWeight,
        private ?DateTimeImmutable $startDate = null,
        private ?Vehicle $mainVehicle = null,
        private array $secondaryVehicles = [],
        private ?Driver $principalDriver = null,
        private array $secondaryDrivers = [],
        private ?string $mtcRegistration = null,
        private ?Party $subcontractor = null,
        private array $specialInstructions = [],
        private ?string $handlingCode = null,
        private ?string $handlingInstructions = null,
        private ?string $transportModeCode = null,
        private ?Party $carrier = null,
        private ?DateTimeImmutable $carrierDeliveryDate = null,
        private ?Weight $itemsWeight = null,
        private ?int $packageCount = null,
    ) {
        if (count($this->secondaryVehicles) > 2) {
            throw InvalidValue::because('SUN-10 admite hasta dos vehículos secundarios.');
        }

        if (count($this->secondaryDrivers) > 2) {
            throw InvalidValue::because('SUN-10 admite hasta dos conductores secundarios.');
        }

        foreach ($this->secondaryDrivers as $driver) {
            if ($driver->role() !== DriverRole::Secondary) {
                throw InvalidValue::because('Los conductores adicionales deben tener rol Secundario.');
            }
        }

        if ($this->principalDriver !== null && $this->principalDriver->role() !== DriverRole::Principal) {
            throw InvalidValue::because('El conductor principal debe tener rol Principal.');
        }
    }

    public function departure(): TransportLocation
    {
        return $this->departure;
    }

    public function arrival(): TransportLocation
    {
        return $this->arrival;
    }

    public function grossWeight(): Weight
    {
        return $this->grossWeight;
    }

    public function startDate(): ?DateTimeImmutable
    {
        return $this->startDate;
    }

    public function mainVehicle(): ?Vehicle
    {
        return $this->mainVehicle;
    }

    /**
     * @return list<Vehicle>
     */
    public function secondaryVehicles(): array
    {
        return $this->secondaryVehicles;
    }

    public function principalDriver(): ?Driver
    {
        return $this->principalDriver;
    }

    /**
     * @return list<Driver>
     */
    public function secondaryDrivers(): array
    {
        return $this->secondaryDrivers;
    }

    public function mtcRegistration(): ?string
    {
        return $this->mtcRegistration;
    }

    public function subcontractor(): ?Party
    {
        return $this->subcontractor;
    }

    /**
     * @return list<string>
     */
    public function specialInstructions(): array
    {
        return $this->specialInstructions;
    }

    public function handlingCode(): ?string
    {
        return $this->handlingCode;
    }

    public function handlingInstructions(): ?string
    {
        return $this->handlingInstructions;
    }

    public function transportModeCode(): ?string
    {
        return $this->transportModeCode;
    }

    public function carrier(): ?Party
    {
        return $this->carrier;
    }

    public function carrierDeliveryDate(): ?DateTimeImmutable
    {
        return $this->carrierDeliveryDate;
    }

    public function itemsWeight(): ?Weight
    {
        return $this->itemsWeight;
    }

    public function packageCount(): ?int
    {
        return $this->packageCount;
    }
}
