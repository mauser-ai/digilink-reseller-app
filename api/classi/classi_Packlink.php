<?php
if (file_exists(__DIR__ . '/../vendor/autoload.php')) { require_once __DIR__ . '/../vendor/autoload.php'; }

\MwSpace\Packlink::setApiKey('fb03ad4f65e5df44d32a06438deb1f74238279ebc3f0474e6d290769b1633b60');

use MwSpace\Packlink\Models\Carrier;

class AppPacklink
{
    private $packages = [];

    public function __construct()
    {
        // Inizializzazione eventuale se necessaria
    }

    /**
     * Adds a package to the packages array.
     *
     * @param array $package
     * @return void
     */
    public function addPackage(array $package)
    {
        $this->packages[] = $package;
    }

    /**
     * Gets carrier prices for the added packages.
     *
     * @param string $fromCountry
     * @param string $fromZip
     * @param string $toCountry
     * @param string $toZip
     * @return string JSON encoded carrier prices
     */
    public function getCarrierPrices($fromCountry, $fromZip, $toCountry, $toZip)
    {
        if (empty($this->packages)) {
            throw new Exception("No packages added");
        }

        try {
            $carrier = Carrier::ship($this->packages);

            $carrier->from([
                'country' => $fromCountry,
                'zip' => $fromZip
            ]);

            $carrier->to([
                'country' => $toCountry,
                'zip' => $toZip
            ]);

            $carriers = $carrier->all();
            $cc = [];

            $minBasePrice = PHP_INT_MAX;
            $cheapestCarrier = null;

            foreach ($carriers as $carrierx) {
                $isDropoffFalse = false;
                $basePrice = null;

                foreach ($carrierx as $k => $v) {
                    if ($k == "dropoff" && $v === false) {
                        $isDropoffFalse = true;
                    }
                    if ($k == "base_price") {
                        $basePrice = $v;
                    }
                }

                if ($isDropoffFalse && $basePrice !== null && $basePrice < $minBasePrice) {
                    $minBasePrice = $basePrice;
                    $cheapestCarrier = $carrierx;
                }
            }

            if ($cheapestCarrier !== null) {
                $cc[] = $cheapestCarrier;
            }

            return json_encode($cc[0]);
        } catch (Exception $e) {
            // Log the error message for debugging purposes
            error_log($e->getMessage());
            throw new Exception("Error fetching carrier prices: " . $e->getMessage());
        }
    }

    public function getCarrierExpress($fromCountry, $fromZip, $toCountry, $toZip)
    {
        if (empty($this->packages)) {
            throw new Exception("No packages added");
        }

        try {
            $carrier = Carrier::ship($this->packages);

            $carrier->from([
                'country' => $fromCountry,
                'zip' => $fromZip
            ]);

            $carrier->to([
                'country' => $toCountry,
                'zip' => $toZip
            ]);

            $carriers = $carrier->all();
            $cc = [];

            $minBasePrice = PHP_INT_MAX;
            $cheapestCarrier = null;

            foreach ($carriers as $carrierx) {
                $isDropoffFalse = false;
                $isExpress = false;
                $basePrice = null;
                $brt = false;
          


                foreach ($carrierx as $k => $v) {


                   

                        if ($k == "dropoff" && $v === false) {
                            $isDropoffFalse = true;
                        }
                        if ($k == "category" && $v === "express") {
                            $isExpress = true;
                        }
                        if ($k == "base_price") {
                            $basePrice = $v;
                        }
                        if ($k == "carrier_name" && $v==="brt") {
                            $brt = true;
                        }
                    
                       
                   
                }

                if ($isDropoffFalse && $isExpress && !$brt && $basePrice !== null && $basePrice < $minBasePrice) {
                    $minBasePrice = $basePrice;
                    $cheapestCarrier = $carrierx;
                }
            }

            if ($cheapestCarrier !== null) {
                $cc[] = $cheapestCarrier;
            }

            return json_encode($cc[0]);
        } catch (Exception $e) {
            // Log the error message for debugging purposes
            error_log($e->getMessage());
            throw new Exception("Error fetching carrier prices: " . $e->getMessage());
        }
    }



}
?>