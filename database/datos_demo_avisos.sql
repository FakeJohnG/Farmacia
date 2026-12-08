-- =====================================================================
--  MediPTY — Datos demo de avisos (RF-11)
--  Ejecutar DESPUÉS de database/db_setup.sql, sobre la base medipty.
--  Las fechas se calculan desde el día en que se ejecuta el script,
--  así siempre hay avisos vigentes, uno programado, uno vencido y uno oculto.
-- =====================================================================
USE medipty;

SET @admin := (SELECT id_usuario FROM usuarios WHERE rol = 'Admin' ORDER BY id_usuario LIMIT 1);

INSERT INTO avisos (id_creador, titulo, contenido, imagen_url, fecha_inicio, fecha_fin, estado_activo) VALUES
(@admin, 'Campaña de vacunación contra la influenza',
 'Del lunes a sábado aplicamos la vacuna contra la influenza estacional en nuestra sucursal. Trae tu cédula y tarjeta de vacunas.',
 NULL, CURDATE() - INTERVAL 5 DAY, CURDATE() + INTERVAL 25 DAY, 1),
(@admin, '10% de descuento en vitaminas',
 'Todas las vitaminas y suplementos tienen 10% de descuento en compras en línea durante este mes.',
 NULL, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 28 DAY, 1),
(@admin, 'Antibióticos solo con receta',
 'Recuerda que, por disposición del MINSA, los antibióticos se venden únicamente con receta médica vigente.',
 NULL, CURDATE() - INTERVAL 30 DAY, CURDATE() + INTERVAL 335 DAY, 1),
(@admin, 'Horario especial de fin de año',
 'El 24 y 31 de diciembre la sucursal cerrará a las 4:00 p.m. Los pedidos en línea se despachan al día siguiente.',
 NULL, CURDATE() + INTERVAL 10 DAY, CURDATE() + INTERVAL 25 DAY, 1),
(@admin, 'Jornada de toma de presión',
 'Toma de presión arterial gratuita durante la semana del corazón.',
 NULL, CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 33 DAY, 1),
(@admin, 'Promoción retirada',
 'Ejemplo de aviso oculto por el administrador: no se muestra en la página de inicio.',
 NULL, CURDATE() - INTERVAL 3 DAY, CURDATE() + INTERVAL 10 DAY, 0);
