<?php

require_once __DIR__ . "/auth.php";

// Hanya admin yang boleh membuka halaman atau proses khusus admin.
requireRole(['admin']);
