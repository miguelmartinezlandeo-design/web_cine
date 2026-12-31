-- >>> Impedir alias duplicados incluso en registros simultáneos
-- Prevalidar alias repetidos con la misma intercalación antes de aplicar.
ALTER TABLE Usuarios
    ADD UNIQUE KEY uq_usuarios_alias (Alias);
