<?php

namespace src\Models\Coordinates;

use Exception;
use src\Models\OcConfig\OcConfig;
use src\Utils\Debug\Debug;
use src\Utils\I18n\I18n;

class GeoCode
{
    private ?string $countryCode = null;

    private ?string $countryName = null;

    private ?string $admCode = null;

    private ?string $admName = null;

    /**
     * function provides information whether any geocode service is available or not
     */
    public static function isGeocodeServiceAvailable(): bool
    {
        return ! (empty(OcConfig::getMapKey('OpenRouteService')));
    }

    /**
     * @return GeoCodeServiceResult[]|null
     * @throws Exception if there is some problem with fetching data from OpenRouteService
     */
    public static function fromOpenRouteService($place): ?array
    {
        $ors_key = OcConfig::getMapKey('OpenRouteService');

        if (empty($ors_key)) {
            Debug::errorLog('No api_key for OpenRouteService in configuration. Check /Config/map.default.php');

            return null;
        }

        $input = urlencode($place);

        // OpenRouteService deprecated api.openrouteservice.org/geocode
        // https://ask.openrouteservice.org/t/deprecating-api-openrouteservice-org-in-favour-of-api-heigit-org/7912
        // https://playground.heigit.org/#/api-docs/pelias/v1/search/get
        $url = "https://api.heigit.org/pelias/v1/search?text={$input}";

        $options = [
            'http' => [
                'header' => [
                    "Authorization: {$ors_key}",
                ],
                'ignore_errors' => true
            ]
        ];

        $context = stream_context_create($options);

        $data = @file_get_contents($url, false, $context);

        if (! $data) {
            Debug::errorLog('Problem with fetching data from ' . $url);

            throw new Exception('Problem with fetching data from OpenRouteService');
        }

        $resp = json_decode($data);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Debug::errorLog('Invalid JSON response from ' . $url . ' ' . json_last_error_msg());
            throw new Exception('Invalid JSON response from OpenRouteService');
        }

        if(isset($resp->error)) {
            $error = " ".$resp->error;
            Debug::errorLog('Problem with fetching data from ' . $url .' '. $error);
            throw new Exception('Problem with fetching data from OpenRouteService');
        }

        // response
        $results = [];

        if (! empty($resp) && isset($resp->features) && is_array($resp->features)) {
            foreach ($resp->features as $feature) {
                $result = new GeoCodeServiceResult();

                // skip incorrect feature
                if (! isset($feature->bbox, $feature->properties) || ! is_array($feature->bbox) || ! is_object($feature->properties)) {
                    continue;
                }

                // skip useless feature
                // according to OpenRouteService documentation localadmin means 'local administrative boundaries'
                // it seems to have very narrow bbox though, not quite suitable
                if (isset($feature->properties->layer) && $feature->properties->layer == 'localadmin') {
                    continue;
                }

                $result->bbox = $feature->bbox;

                if (isset($feature->properties->name)) {
                    $result->name = $feature->properties->name;
                }

                if (isset($feature->properties->layer)) {
                    $result->layer = $feature->properties->layer;
                }

                if (isset($feature->properties->country_a)) {
                    $result->countryCode = $feature->properties->country_a;
                }

                if (isset($feature->properties->region)) {
                    $result->region = $feature->properties->region;
                }

                $results[] = $result;
            }
        }

        return $results;
    }

    /**
     * Reverse geocoder based on Google Geocoding API
     * @see https://developers.google.com/maps/documentation/geocoding/intro#ReverseGeocoding
     */
    public static function fromGoogleApi(Coordinates $coords): ?GeoCode
    {
        $googleMapKey = OcConfig::instance()->getGoogleMapKey();
        $lat = $coords->getLatitude();
        $lon = $coords->getLongitude();

        if (empty($googleMapKey)) {
            return null;
        }

        $language = I18n::getCurrentLang();
        $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lat},{$lon}"
        . "&key={$googleMapKey}&language={$language}&result_type=administrative_area_level_1";

        $data = @file_get_contents($url);
        $resp = json_decode($data);

        if ($resp->status != 'OK') {
            return null;
        }

        $instance = new self();

        // this JSON is a little complicated - find administrative_area_level_1 record
        foreach ($resp->results as $record) {
            if (in_array('administrative_area_level_1', $record->types)) {
                $address = $record->address_components;

                foreach ($address as $level) {
                    if (in_array('administrative_area_level_1', $level->types)) {
                        $instance->admCode = $level->short_name;
                        $instance->admName = $level->long_name;
                    }

                    if (in_array('country', $level->types)) {
                        $instance->countryCode = $level->short_name;
                        $instance->countryName = $level->long_name;
                    }
                }
            }
        }

        return $instance;
    }

    /**
     * Reverse geocoding based on MapQuest service
     * @see https://developer.mapquest.com/documentation/geocoding-api/ for details
     * @return GeoCode|null - result object or NULL
     */
    public static function fromMapQuestApi(Coordinates $coords): ?GeoCode
    {
        $key = OcConfig::instance()->getMapQuestKey();

        if (empty($key)) {
            return null;
        }

        $lat = $coords->getLatitude();
        $lon = $coords->getLongitude();

        $url = "https://www.mapquestapi.com/geocoding/v1/reverse?key={$key}"
        . "&location={$lat}%2C{$lon}&outFormat=json&thumbMaps=false";

        $data = @file_get_contents($url);
        $resp = json_decode($data);

        if (is_null($resp) || ! isset($resp->results)) {
            return null;
        }

        $instance = new self();

        if (is_array($resp->results) && ! empty($resp->results)) {
            $data = $resp->results[0];

            if (is_array($data->locations) && ! empty($data->locations)) {
                $data = $data->locations[0];
                $instance->countryCode = $data->adminArea1;
                $instance->admCode = $data->adminArea3;
            }
        }

        $instance->countryName = $instance->countryCode;
        $instance->admName = $instance->admCode;

        return $instance;
    }

    /**
     * Reverse geocoding based on Nominatim (OpenStreetMap) service
     * @see https://nominatim.org/release-docs/latest/api/Reverse/ for details
     * @return GeoCode|null - result object or NULL
     */
    public static function fromNominatimApi(Coordinates $coords): ?GeoCode
    {
        $lat = $coords->getLatitude();
        $lon = $coords->getLongitude();
        $url = "https://nominatim.openstreetmap.org/reverse?lat={$lat}&lon={$lon}&zoom=5&accept-language=*&format=jsonv2";

        $context = stream_context_create([
            'http' => [
                'header' => "User-Agent: ".OcConfig::getSiteName()."\r\n"
            ]
        ]);

        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            return null;
        }

        $data = json_decode($response, true);

        if (isset($data['error']) || !isset($data['address'])) {
            return null;
        }

        $instance = new self();

        $addressType = $data['addresstype'] ?? 'county';
        $instance->countryCode = $data['address']['country_code'] ?? null;
        $instance->countryName = $data['address']['country'] ?? null;
        $instance->admCode = $data['address'][$addressType] ?? null;
        $instance->admName = $data['address'][$addressType] ?? null;

        return $instance;
    }


    public function getCountryCode(): ?string
    {
        return $this->countryCode;
    }

    public function getCountryName(): ?string
    {
        return $this->countryName;
    }

    public function getAdmCode(): ?string
    {
        return $this->admCode;
    }

    public function getAdmName(): ?string
    {
        return $this->admName;
    }

    public function getDescription($separator = '-'): string
    {
        if ($this->countryName) {
            $country = $this->countryName;
        } else {
            $country = '?';
        }

        if ($this->admName) {
            $adm = $this->admName;
        } else {
            $adm = '?';
        }

        return $country . $separator . $adm;
    }
}
