<?php

namespace OpenXPort\Jmap\Calendar;

use JsonSerializable;
use OpenXPort\Util\AdapterUtil;
use OpenXPort\Util\Logger;

class Calendar implements JsonSerializable
{
    private $id;
    private $name;
    private $description;
    private $color;
    private $sortOrder;
    private $isDefault;
    private $isVisible;
    private $shareWith;
    private $role;
    private $isSubscribed;
    private $myRights;
    private $defaultAlertsWithTime;
    private $defaultAlertsWithoutTime;
    private $timeZone;

    private $customProperties = [];

    public function getId()
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;
    }

    public function getName()
    {
        return $this->name;
    }

    public function setName($name)
    {
        $this->name = $name;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function setDescription($description)
    {
        $this->description = $description;
    }

    public function getColor()
    {
        return $this->color;
    }

    public function setColor($color)
    {
        $this->color = $color;
    }

    public function getSortOrder()
    {
        return $this->sortOrder;
    }

    public function setSortOrder($sortOrder)
    {
        $this->sortOrder = $sortOrder;
    }

    public function getIsDefault()
    {
        return $this->isDefault;
    }

    public function setIsDefault($isDefault)
    {
        $this->isDefault = $isDefault;
    }

    public function getIsVisible()
    {
        return $this->isVisible;
    }

    public function setIsVisible($isVisible)
    {
        $this->isVisible = $isVisible;
    }

    public function getShareWith()
    {
        return $this->shareWith;
    }

    public function setShareWith($shareWith)
    {
        $this->shareWith = $shareWith;
    }

    public function getRole()
    {
        return $this->role;
    }

    public function setRole($role)
    {
        $this->role = $role;
    }

    public function getIsSubscribed()
    {
        return $this->isSubscribed;
    }

    public function setIsSubscribed($isSubscribed)
    {
        $this->isSubscribed = $isSubscribed;
    }

    public function getMyRights()
    {
        return $this->myRights;
    }

    public function setMyRights($myRights)
    {
        $this->myRights = $myRights;
    }

    public function getDefaultAlertsWithTime()
    {
        return $this->defaultAlertsWithTime;
    }

    public function setDefaultAlertsWithTime($defaultAlertsWithTime)
    {
        $this->defaultAlertsWithTime = $defaultAlertsWithTime;
    }

    public function getDefaultAlertsWithoutTime()
    {
        return $this->defaultAlertsWithoutTime;
    }

    public function setDefaultAlertsWithoutTime($defaultAlertsWithoutTime)
    {
        $this->defaultAlertsWithoutTime = $defaultAlertsWithoutTime;
    }

    public function getTimeZone()
    {
        return $this->timeZone;
    }

    public function setTimeZone($timeZone)
    {
        $this->timeZone = $timeZone;
    }

    public function addCustomProperty($propertyName, $value)
    {
        $this->customProperties[$propertyName] = $value;
    }

    public function getCustomProperties()
    {
        return $this->customProperties;
    }

    /**
     * Parses a Calendar object from the given JSON representation.
     *
     * @param mixed $json String/Array containing a calendar in JSON format.
     *
     * @return Calendar containing any properties that can be parsed from the given JSON string/array.
     */
    public static function fromJson($json)
    {
        if (is_string($json)) {
            $json = json_decode($json);
        }

        $classInstance = new self();

        foreach ($json as $key => $value) {
            // The "@type" poperty is defined as "type" in the custom classes.
            if ($key == "@type") {
                $key = "type";
            }

            if (!property_exists($classInstance, $key)) {
                $logger = Logger::getInstance();
                $logger->warning("File contains property not existing in " . self::class . ": $key");

                $classInstance->addCustomProperty($key, $value);
                continue;
            }

            // Since all of the properties are private, using this will allow access to the setter
            // functions of any given property.
            // Caution! In order for this to work, every setter method needs to match the property
            // name. So for a var fooBar, the setter needs to be named setFooBar($fooBar).
            $setPropertyMethod = "set" . ucfirst($key);

            // As custom properties are already added to the object this will only happen if there is a
            // mistake in the class as in a missing or misspelled setter.
            if (!method_exists($classInstance, $setPropertyMethod)) {
                $logger = Logger::getInstance();
                $logger->warning(self::class . " is missing a setter for $key.");

                $classInstance->addCustomProperty($key, $value);
                continue;
            }

            // Parse nested objects
            if ($key == "myRights") {
                $value = CalendarRights::fromJson($value);
            } elseif ($key == "defaultAlertsWithTime" || $key == "defaultAlertsWithoutTime") {
                if (is_object($value) || is_array($value)) {
                    $alerts = [];
                    foreach ($value as $alertId => $alertData) {
                        $alerts[$alertId] = Alert::fromJson([$alertId => $alertData]);
                    }
                    $value = $alerts;
                }
            }

            $classInstance->{"$setPropertyMethod"}($value);
        }
        return $classInstance;
    }


    #[\ReturnTypeWillChange]
    public function jsonSerialize()
    {
        return (object) array_filter([
            "id" => $this->getId(),
            "name" => $this->getName(),
            "description" => $this->getDescription(),
            "color" => $this->getColor(),
            "sortOrder" => $this->getSortOrder(),
            "isDefault" => $this->getIsDefault(),
            "isVisible" => $this->getIsVisible(),
            "shareWith" => $this->getShareWith(),
            "role" => $this->getRole(),
            "isSubscribed" => $this->getIsSubscribed(),
            "myRights" => $this->getMyRights(),
            "defaultAlertsWithTime" => $this->getDefaultAlertsWithTime(),
            "defaultAlertsWithoutTime" => $this->getDefaultAlertsWithoutTime(),
            "timeZone" => $this->getTimeZone()
        ], function ($val) {
            return !is_null($val);
        });
    }

    /**
     * Sanitize free text fields that could potentially contain Unicode chars.
     * Only called in case an error is observed during JSON encoding.
     */
    public function sanitizeFreeText()
    {
        $this->name = AdapterUtil::reencode($this->name);
        $this->description = AdapterUtil::reencode($this->description);
    }
}
