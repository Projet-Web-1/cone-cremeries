<?php

namespace App\Providers;

use App\Models;

/**
 * Valide les champs d'un formulaire et recueille les erreurs par champ.
 */
class Validator
{

    private $errors = array();
    private string $key;
    private string $value;
    private string $name;

    /**
     * Sélectionne le champ auquel les prochaines règles seront appliquées.
     *
     * @param string $key Clé du champ dans les données du formulaire.
     * @param string $value Valeur du champ à vérifier.
     * @param string|null $name Libellé utilisé dans les messages d'erreur.
     * @return $this Le validateur pour enchaîner les règles.
     */
    public function field(string $key, string $value, $name = null)
    {
        $this->key = $key;
        $this->value = $value;
        if ($name == null) {
            $this->name = ucfirst($key);
        } else {
            $this->name = ucfirst($name);
        }
        return $this;
    }

    /**
     * Ajoute une erreur si PHP considère la valeur comme vide (inclut chaîne vide chaîne '0').
     *
     * @return $this Le validateur pour enchaîner les règles.
     */
    public function required()
    {
        if (empty($this->value)) {
            $this->errors[$this->key] = "$this->name is required";
        }
        return $this;
    }

    /**
     * Vérifie la longueur minimale de la valeur avec strlen().
     *
     * @param int $length Longueur minimale en octets.
     * @return $this Le validateur pour enchaîner les règles.
     */
    public function min(int $length)
    {
        if (strlen($this->value) < $length) {
            $this->errors[$this->key] = "$this->name must be equal or greatter than $length characters";
        }
        return $this;
    }

    /**
     * Vérifie la longueur maximale de la valeur avec strlen().
     *
     * @param int $length Longueur maximale en octets.
     * @return $this Le validateur pour enchaîner les règles.
     */
    public function max(int $length)
    {
        if (strlen($this->value) > $length) {
            $this->errors[$this->key] = "$this->name must be equal or less than $length characters";
        }
        return $this;
    }

    /**
     * Convertit une valeur en entier strictement positif.
     *
     * @param mixed $value Valeur à vérifier, généralement issue d'un formulaire.
     * @return int|null L'entier s'il est supérieur ou égal à 1, sinon null.
     */
    public static function positiveInt(mixed $value): ?int
    {
        if (!is_int($value) && !is_string($value)) {
            return null;
        }

        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $id === false ? null : $id;
    }

    /** Note de 1 à 5, par pas de 0,5. Aucun arrondi des entrées invalides. */
    public static function reviewRating(mixed $value): ?float
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }
        if (!preg_match('/^(?:[1-4](?:[.,][05])?|5(?:[.,]0)?)$/D', (string) $value)) {
            return null;
        }
        return (float) str_replace(',', '.', (string) $value);
    }

    /**
     * Vérifie que le champ contient un entier différent de zéro.
     *
     * @return void
     */
    public function int()
    {
        if (!filter_var($this->value, FILTER_VALIDATE_INT)) {
            $this->errors[$this->key] = "$this->name must be an integer";
        }
    }

    /**
     * Vérifie le format du courriel si PHP considère la valeur comme non vide.
     *
     * @return $this Le validateur pour enchaîner les règles.
     */
    public function email()
    {
        if (!empty($this->value) && !filter_var($this->value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$this->key] = "Invalid $this->name format";
        }
        return $this;
    }

    /**
     * Ajoute une erreur si la valeur existe déjà pour ce champ dans le modèle.
     *
     * @param string $model Nom court du modèle dans App\Models.
     * @return $this Le validateur pour enchaîner les règles.
     */
    public function unique(string $model)
    {
        $model = 'App\\Models\\' . $model;
        $model = new $model;
        $unique = $model->unique($this->key, $this->value);
        if ($unique) {
            $this->errors[$this->key] = "$this->name must be unique";
        }
        return $this;
    }

    /**
     * Indique si la validation s'est terminée sans erreur.
     *
     * @return true|null True si aucune erreur n'a été ajoutée, sinon null.
     */
    public function isSuccess()
    {
        if (empty($this->errors)) return true;
    }

    /**
     * Récupère les messages d'erreur associés aux champs.
     *
     * @return array<string, string>|null Les erreurs par clé de champ, ou null si la validation a réussi.
     */
    public function getErrors()
    {
        if (!$this->isSuccess()) return $this->errors;
    }
}
