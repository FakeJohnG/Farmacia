--  MediPTY — Datos demo de inventario
--  Ejecutar DESPUÉS de database/db_setup.sql, sobre la base medipty.
--  Agrega 8 categorías y 17 medicamentos (uno dado de baja como ejemplo).

USE medipty;

INSERT INTO categorias (id_categoria, nombre, descripcion) VALUES
(1, 'Analgésicos',             'Alivio del dolor y la fiebre'),
(2, 'Antiinflamatorios',       'Reducen inflamación y dolor (AINEs)'),
(3, 'Antibióticos',            'Tratamiento de infecciones bacterianas. Venta con receta'),
(4, 'Antialérgicos',           'Antihistamínicos para alergias'),
(5, 'Gastrointestinales',      'Acidez, diarrea y protección gástrica'),
(6, 'Vitaminas y suplementos', 'Complementos nutricionales'),
(7, 'Respiratorios',           'Tos, congestión y expectorantes'),
(8, 'Dermatológicos',          'Cremas y ungüentos de uso tópico');

INSERT INTO medicamentos
  (id_categoria, nombre_comercial, principio_activo, concentracion, presentacion, precio, stock, imagen_url, estado_activo) VALUES
(1, 'Paracetamol',            'Acetaminofén',                         '500mg',       'Caja 20 Tab',         3.50, 48, NULL, 1),
(1, 'Acetaminofén Infantil',  'Acetaminofén',                         '160mg/5ml',   'Frasco 120ml',        4.75, 22, NULL, 1),
(2, 'Ibuprofeno',             'Ibuprofeno',                           '400mg',       'Caja 10 Cap',         4.25, 30, NULL, 1),
(2, 'Naproxeno Sódico',       'Naproxeno',                            '550mg',       'Caja 10 Tab',         6.80, 15, NULL, 1),
(2, 'Diclofenaco',            'Diclofenaco sódico',                   '50mg',        'Caja 20 Tab',         5.40,  4, NULL, 1),
(3, 'Amoxicilina',            'Amoxicilina',                          '500mg',       'Caja 21 Cap',         8.90,  3, NULL, 1),
(3, 'Azitromicina',           'Azitromicina',                         '500mg',       'Caja 3 Tab',         12.50, 10, NULL, 1),
(4, 'Loratadina',             'Loratadina',                           '10mg',        'Caja 10 Tab',         3.95, 40, NULL, 1),
(4, 'Cetirizina',             'Cetirizina',                           '10mg',        'Caja 10 Tab',         4.60,  0, NULL, 1),
(5, 'Omeprazol',              'Omeprazol',                            '20mg',        'Caja 14 Cap',         7.25, 25, NULL, 1),
(5, 'Loperamida',             'Loperamida',                           '2mg',         'Caja 12 Tab',         3.10, 18, NULL, 1),
(5, 'Sales de Rehidratación', 'Sales de rehidratación oral',          '27.9g',       'Sobre 1 unidad',      0.85, 60, NULL, 1),
(6, 'Vitamina C',             'Ácido ascórbico',                      '1g',          'Tubo 10 Tab Eferv.',  5.90, 35, NULL, 1),
(6, 'Complejo B',             'Tiamina, piridoxina, cianocobalamina', '100/100/1mg', 'Caja 30 Tab',         6.35, 12, NULL, 1),
(7, 'Ambroxol Jarabe',        'Ambroxol',                             '30mg/5ml',    'Frasco 120ml',        5.15,  9, NULL, 1),
(8, 'Hidrocortisona Crema',   'Hidrocortisona',                       '1%',          'Tubo 30g',            4.40, 14, NULL, 1),
-- Ejemplo de baja lógica: producto retirado del mercado; se conserva por el historial de pedidos
(5, 'Ranitidina',             'Ranitidina',                           '150mg',       'Caja 20 Tab',         4.10,  0, NULL, 0);
