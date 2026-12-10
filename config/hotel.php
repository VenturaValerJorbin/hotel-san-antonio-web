<?php
// Datos del hotel (los usan el pie de pagina, contacto, ubicacion y las paginas legales)
return [
    "nombre" => "Hotel Turístico San Antonio",
    "pisos" => [1, 2, 3],
    "direccion" => "Jr. Amazonas N.° 456, Bagua, Amazonas, Perú",
    "telefono" => "(041) 634485",
    "whatsapp" => "51914137531",
    "whatsapp_texto" => "914 137 531",
    "yape" => "929 179 237",
    "correo" => "hotelturisticosanantonio@gmail.com",
    "recepcion" => "Recepción las 24 horas",
    // Foto de la pagina "Nosotros"; si es null se muestra un marcador en su lugar
    "foto_nosotros" => "assets/img/hero/recepcion.jpg",
    // Las redes sociales vacias no se muestran en el pie de pagina
    "redes" => [
        "facebook" => "",
        "instagram" => "",
        "tiktok" => "",
    ],
];
