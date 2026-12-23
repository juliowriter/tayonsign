<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'email' => 'Escribe un correo válido.',
    'string' => 'El campo :attribute debe ser texto.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'in' => 'El valor de :attribute no es válido.',
    'unique' => 'Este :attribute ya está en uso.',
    'file' => 'El campo :attribute debe ser un archivo.',
    'mimes' => 'El :attribute debe ser de tipo: :values.',
    'uploaded' => 'No se pudo subir el :attribute.',
    'max' => [
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
        'file' => 'El :attribute no puede superar :max KB.',
        'string' => 'El campo :attribute no puede tener más de :max caracteres.',
    ],
    'min' => [
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'attributes' => [
        'name' => 'nombre', 'email' => 'correo', 'password' => 'contraseña', 'text' => 'lista', 'upload' => 'archivo',
        'winnersCount' => 'número de ganadores', 'listName' => 'nombre', 'newPassword' => 'nueva contraseña',
        'currentPassword' => 'contraseña actual', 'tokenInput' => 'token de API', 'newEntries' => 'participantes',
    ],
];
