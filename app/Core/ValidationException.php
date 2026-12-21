<?php

/**
 * Erreur de validation ou de règle métier, avec le détail par champ.
 * ParcelleApiController la transforme en réponse JSON : { ok:false, error:"...", data:{ errors:{champ:message} } }
 */
class ValidationException extends Exception
{
    private $errors;

    /** @param string|null $message  par défaut : le message du premier champ en erreur */
    public function __construct(array $errors, $message = null)
    {
        if ($message === null) {
            $message = $errors ? (string)reset($errors) : 'Veuillez corriger les champs indiqués.';
        }
        parent::__construct($message);
        $this->errors = $errors;
    }

    /** Lève l'exception si le tableau d'erreurs n'est pas vide. */
    public static function throwIf(array $errors)
    {
        if (!empty($errors)) {
            throw new self($errors);
        }
    }

    public function getErrors()
    {
        return $this->errors;
    }
}
