CREATE TABLE IF NOT EXISTS personas (
    id INT NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(254) COLLATE utf8mb4_0900_ai_ci NOT NULL,
    telefono VARCHAR(9) NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_personas_email (email),
    UNIQUE KEY uq_personas_telefono (telefono)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci;
