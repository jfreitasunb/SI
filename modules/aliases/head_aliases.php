<?php
   $idmodule = 95;
   require("../../global/header.php");

   // Conecta ao banco pykota via PDO usando credenciais fora do versionamento.
   function connect_pykota()
   {
     $cfg    = db_config();
     $host   = $cfg['pykota_host'];
     $port   = $cfg['pykota_port'];
     $dbname = $cfg['pykota_dbname'];
     $user   = $cfg['pykota_user'];
     $passwd = $cfg['pykota_passwd'];
     if ($passwd === null || $passwd === '') {
         die(error("Configuracao do banco pykota ausente: defina pykota_passwd em global/db_config.php ou PYKOTA_DB_PASSWD."));
     }
     try {
         $dsn = "pgsql:host=" . $host . ";port=" . $port . ";dbname=" . $dbname;
         $pdo = new PDO($dsn, $user, $passwd, array(
             PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         ));
         return $pdo;
     } catch (PDOException $e) {
         error_log("connect_pykota: " . $e->getMessage());
         die(error("Erro ao conectar ao servidor de banco de dados. Tente novamente mais tarde."));
     }
   }
?>
