INSERT INTO rol (id, nombre) VALUES (1, 'administrador'),(2, 'recepcionista'),(3, 'superadministrador');





INSERT INTO tipo_habitacion (id, nombre, descripcion, detalle, capacidad, precio_noche) VALUES
(1, 'Simple', 'Habitación sencilla y cómoda para una persona.',
 'La habitación Simple del Hotel San Antonio ofrece un ambiente tranquilo y funcional, ideal para viajeros que buscan descanso y buen precio en el corazón de Bagua.', 1, 100.00),(2, 'Ejecutiva', 'Habitación ejecutiva con escritorio y agua caliente para una persona.',
 'Pensada para quienes viajan por trabajo: escritorio, silla y aire acondicionado en un ambiente ordenado y silencioso, con baño privado con agua caliente para un mayor confort después de la jornada.', 1, 130.00),(3, 'Matrimonial', 'Cama de dos plazas para dos personas.',
 'Habitación matrimonial amplia y acogedora, ideal para parejas que visitan Bagua por turismo o descanso.', 2, 130.00),(4, 'Doble', 'Dos camas para dos personas.',
 'Habitación con dos camas individuales, perfecta para amigos, familiares o compañeros de viaje.', 2, 150.00),(5, 'Suite', 'Suite con mayor espacio para dos personas.',
 'La Suite ofrece más espacio y comodidad, con un ambiente elegante para quienes desean una estadía especial.', 2, 150.00),(6, 'King', 'Amplia y cómoda, perfecta para una estadía de descanso.',
 'La habitación King del Hotel San Antonio ofrece un ambiente amplio, elegante y acogedor, ideal para quienes buscan comodidad y tranquilidad en el corazón de la Amazonía. Disfruta de una cama king, espacios bien iluminados y una vista privilegiada a la naturaleza de Bagua.', 2, 180.00);



INSERT INTO habitacion (numero, piso, tipo_id)
SELECT h.numero, h.piso, t.id
FROM (
    SELECT '101' AS numero, 1 AS piso, 'Simple' AS tipo UNION ALL SELECT '102', 1, 'Ejecutiva' UNION ALL SELECT '103', 1, 'Ejecutiva'
    UNION ALL SELECT '104', 1, 'Simple' UNION ALL SELECT '105', 1, 'Ejecutiva' UNION ALL SELECT '106', 1, 'Ejecutiva'
    UNION ALL SELECT '201', 2, 'Matrimonial' UNION ALL SELECT '202', 2, 'Doble' UNION ALL SELECT '203', 2, 'Suite'
    UNION ALL SELECT '204', 2, 'King' UNION ALL SELECT '205', 2, 'Matrimonial' UNION ALL SELECT '206', 2, 'Doble'
    UNION ALL SELECT '301', 3, 'Simple' UNION ALL SELECT '302', 3, 'Ejecutiva' UNION ALL SELECT '303', 3, 'Matrimonial'
    UNION ALL SELECT '304', 3, 'Doble' UNION ALL SELECT '305', 3, 'Suite'
) h
JOIN tipo_habitacion t ON t.nombre = h.tipo
ORDER BY h.numero;

INSERT INTO servicio (nombre, icono) VALUES
('Baño privado','bi-droplet'),('Aire acondicionado','bi-snow'),('TV','bi-tv'),('Armario','bi-door-closed'),
('Escritorio','bi-laptop'),('Wi-Fi gratis','bi-wifi'),('Cochera gratis','bi-car-front'),('Agua caliente','bi-thermometer-half');


INSERT INTO tipo_servicio (tipo_id, servicio_id)
SELECT t.id, s.id FROM tipo_habitacion t CROSS JOIN servicio s WHERE s.nombre <> 'Agua caliente';

INSERT INTO tipo_servicio (tipo_id, servicio_id)
SELECT t.id, s.id FROM tipo_habitacion t CROSS JOIN servicio s
WHERE s.nombre = 'Agua caliente' AND t.nombre <> 'Simple';




INSERT INTO foto_tipo_habitacion (tipo_id, ruta, orden) VALUES
(1, 'assets/img/simple/economic-room1.avif', 1),
(1, 'assets/img/simple/economic-room2.avif', 2),
(1, 'assets/img/simple/economic-room3.avif', 3),
(1, 'assets/img/simple/economic-room4.avif', 4),
(1, 'assets/img/simple/economic-room5.avif', 5);


INSERT INTO foto_tipo_habitacion (tipo_id, ruta, orden) VALUES
(2, 'assets/img/ejecutiva/hiabitacion_deluxe1.avif', 1),
(2, 'assets/img/ejecutiva/hiabitacion_deluxe2.avif', 2),
(2, 'assets/img/ejecutiva/hiabitacion_deluxe3.avif', 3),
(2, 'assets/img/ejecutiva/hiabitacion_deluxe4.avif', 4),
(2, 'assets/img/ejecutiva/hiabitacion_deluxe5.avif', 5),
(2, 'assets/img/ejecutiva/hiabitacion_deluxe6.avif', 6),
(2, 'assets/img/ejecutiva/hiabitacion_deluxe7.avif', 7),
(2, 'assets/img/ejecutiva/hiabitacion_deluxe8.avif', 8),
(2, 'assets/img/ejecutiva/9hiabitacion_deluxe.avif', 9);


INSERT INTO foto_tipo_habitacion (tipo_id, ruta, orden) VALUES
(3, 'assets/img/matrimonial/habitacion_queen1.avif', 1),
(3, 'assets/img/matrimonial/habitacion_queen2.avif', 2),
(3, 'assets/img/matrimonial/habitacion_queen3.avif', 3),
(3, 'assets/img/matrimonial/habitacion_queen4.avif', 4);


INSERT INTO foto_tipo_habitacion (tipo_id, ruta, orden) VALUES
(4, 'assets/img/doble/habitacion-doble1.avif', 1),
(4, 'assets/img/doble/habitacion-doble2.avif', 2),
(4, 'assets/img/doble/habitacion-doble3.avif', 3),
(4, 'assets/img/doble/habitacion-doble4.avif', 4),
(4, 'assets/img/doble/habitacion-doble5.avif', 5),
(4, 'assets/img/doble/habitacion-doble6.avif', 6),
(4, 'assets/img/doble/habitacion-doble7.avif', 7),
(4, 'assets/img/doble/habitacion-doble8.avif', 8),
(4, 'assets/img/doble/habitacion-doble9.avif', 9),
(4, 'assets/img/doble/habitacion-doble10.avif', 10),
(4, 'assets/img/doble/habitacion-doble11.avif', 11),
(4, 'assets/img/doble/habitacion-doble12.avif', 12),
(4, 'assets/img/doble/habitacion-doble13.avif', 13),
(4, 'assets/img/doble/habitacion-doble14.avif', 14),
(4, 'assets/img/doble/habitacion-doble15.avif', 15),
(4, 'assets/img/doble/habitacion-doble16.avif', 16),
(4, 'assets/img/doble/habitacion-doble17.avif', 17),
(4, 'assets/img/doble/habitacion-doble18.avif', 18);


INSERT INTO foto_tipo_habitacion (tipo_id, ruta, orden) VALUES
(5, 'assets/img/suite/1deluxe-suite.avif', 1),
(5, 'assets/img/suite/2deluxe-suite.avif', 2),
(5, 'assets/img/suite/3deluxe-suite.avif', 3);


INSERT INTO foto_tipo_habitacion (tipo_id, ruta, orden) VALUES
(6, 'assets/img/king/unior-suite1.avif', 1),
(6, 'assets/img/king/unior-suite2.avif', 2),
(6, 'assets/img/king/unior-suite3.avif', 3),
(6, 'assets/img/king/unior-suite4.avif', 4),
(6, 'assets/img/king/unior-suite5.avif', 5),
(6, 'assets/img/king/unior-suite6.avif', 6),
(6, 'assets/img/king/unior-suite7.avif', 7);

INSERT INTO parametro (clave, valor, descripcion) VALUES
('soles_por_punto',   '10', 'Soles gastados por cada punto ganado'),
('puntos_bienvenida', '0',  'Puntos otorgados al registrarse un huesped nuevo');


INSERT INTO plan_pension (id, nombre, descripcion, precio_por_noche, orden) VALUES
(1, 'Solo alojamiento', 'Solo la habitacion, sin comidas incluidas.', 0.00, 1),(2, 'Alojamiento y desayuno', 'Incluye el desayuno para los huespedes de la habitacion.', 15.00, 2),(3, 'Media pensión', 'Desayuno y una comida mas (almuerzo o cena, a eleccion), cualquier plato de la carta.', 35.00, 3),(4, 'Pensión completa', 'Desayuno, almuerzo y cena incluidos, cualquier plato de la carta.', 55.00, 4);

INSERT INTO categoria_producto (id, nombre) VALUES (1, 'Menú del día'),(2, 'Platos a la carta'),(3, 'Desayunos');

INSERT INTO producto (id, categoria_id, nombre, descripcion, precio) VALUES
(1, 1,'Menú S/ 12','Sopa del día, segundo con guarnicion y bebida natural.',12.00),(2, 1,'Menú S/ 16','Sopa del día, segundo con guarnicion, bebida natural y postre del día.',16.00),(3, 2,'Cecina con patacones','Tradicional sabor amazónico, acompañada de patacones dorados.',NULL),(4, 2,'Chaufa amazónico','Nuestro toque selvático del clásico chaufa, con ingredientes de la región.',NULL),(5, 2,'Tilapia','Fresca y sabrosa, preparada al momento.',NULL),(6, 2,'Trucha','Deliciosa trucha de la región, con el inconfundible sabor amazónico.',NULL),(7, 2,'Pato','Una especialidad de la selva peruana, con sabor único y tradicional.',NULL),(8, 2,'Gallina','Receta tradicional, preparada con el auténtico sabor de nuestra tierra.',NULL),(9, 3,'Desayuno regional','Desayuno con productos de la región.',NULL);







INSERT INTO recompensa (nombre, descripcion, puntos_requeridos, noches_minimas, tipo, valor, producto_id, plan_pension_id, consume_puntos) VALUES
('Pago fraccionado','Reserva pagando solo el 50 % ahora y el resto al llegar.',100,NULL,'pago_fraccionado',50,NULL,NULL,0),
('Desayuno de cortesía','Descuento fijo en tu reserva, equivalente a un desayuno, en cada estadía.',100,NULL,'producto',15.00,
    (SELECT id FROM producto WHERE nombre = 'Desayuno regional'),NULL,0),
('Pensión completa por un día','Descuento fijo en tu reserva, equivalente a un día de pensión completa, en cada estadía. Requiere una estadía de 2 noches o más.',150,2,'plan_pension',55.00,NULL,
    (SELECT id FROM plan_pension WHERE nombre = 'Pensión completa'),0),
('10 % de descuento','Descuento sobre el costo de la estadía.',300,NULL,'descuento',10,NULL,NULL,0),
('15 % de descuento','El mayor descuento del programa, para nuestros huéspedes más frecuentes.',500,NULL,'descuento',15,NULL,NULL,0);


INSERT INTO lugar_turistico (id, nombre, categoria, descripcion, foto) VALUES
(1, 'Pongo de Rentema','Naturaleza','Impresionante cañón del río Marañón, con paisajes únicos y gran belleza natural.','assets/img/recomendaciones/pongo-rentema.avif'),(2, 'Sitio Arqueológico Las Juntas','Arqueología','Importante centro ceremonial prehispánico con historia y vistas privilegiadas.','assets/img/recomendaciones/las-juntas.avif'),(3, 'Catarata Tsuntsuntsa','Cascada','Espectacular caída de agua rodeada de vegetación, ideal para los amantes de la naturaleza.','assets/img/recomendaciones/tsuntsuntsa.avif'),(4, 'Catarata Nueva Esperanza (Numparket)','Cascada','Un paraíso natural de aguas cristalinas, perfecto para la aventura y el descanso.','assets/img/recomendaciones/nueva-esperanza.avif'),(5, 'Cataratas del Bijao','Cascada','Conjunto de hermosas caídas de agua y pozas naturales en un entorno selvático.','assets/img/recomendaciones/bijao.avif'),(6, 'Plaza de Armas de Bagua','Cultura','El corazón de la ciudad, con su iglesia, áreas verdes y el encanto de la vida local.','assets/img/recomendaciones/plaza-armas-bagua.avif');


INSERT INTO huesped (id, tipo_documento, numero_documento, nombre_completo, correo, telefono) VALUES
(1, 'DNI','70000001','Carlos Pérez Díaz','carlos@example.com','999111222'),(2, 'DNI','70000002','María López Rojas','maria@example.com','999333444');

INSERT INTO movimiento_puntos (huesped_id, tipo, puntos, descripcion) VALUES
(1, 'ajuste', 150, 'Puntos iniciales de prueba');


UPDATE producto SET foto = 'assets/img/restaurante/secina con patacones.jpg' WHERE nombre = 'Cecina con patacones';
UPDATE producto SET foto = 'assets/img/restaurante/Chaufa amazónico.jpg'     WHERE nombre = 'Chaufa amazónico';
UPDATE producto SET foto = 'assets/img/restaurante/Tilapia.jpg'              WHERE nombre = 'Tilapia';
UPDATE producto SET foto = 'assets/img/restaurante/Trucha.jpg'               WHERE nombre = 'Trucha';
UPDATE producto SET foto = 'assets/img/restaurante/Pato.jpg'                 WHERE nombre = 'Pato';
UPDATE producto SET foto = 'assets/img/restaurante/Gallina.jpg'              WHERE nombre = 'Gallina';
