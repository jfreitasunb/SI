<?php

require("head_admin.php");
exige_post();
exige_escrita();

$tipo_documento = isset($_POST['id_tipo']) ? $_POST['id_tipo'] : '';
$assunto        = isset($_POST['assunto']) ? $_POST['assunto'] : '';
$anexo          = isset($_POST['anexo']) ? $_POST['anexo'] : '';
$vocativo       = isset($_POST['vocativo']) ? $_POST['vocativo'] : '';
$mensagem       = isset($_POST['mensagem']) ? $_POST['mensagem'] : '';
$desfecho       = isset($_POST['desfecho']) ? $_POST['desfecho'] : '';
$via            = isset($_POST['via']) ? $_POST['via'] : '';
$destino        = isset($_POST['destino']) ? $_POST['destino'] : '';

$resultado1 = db_query(
    "INSERT INTO admin_modelo (id_modelo,id_tipo,assunto,anexo,vocativo,mensagem,desfecho,via,destino,campo_8,campo_9,campo_10) VALUES(default,?,?,?,?,?,?,?,?,'','','')",
    array($tipo_documento, $assunto, $anexo, $vocativo, $mensagem, $desfecho, $via, $destino)
);
?>
<html>
<head>
<meta charset="UTF-8">
<title>Servidor Administrativo</title>
<link type="text/css" rel="stylesheet" href="../../global/grafic.css">
</head>
<body>
<table class="big">
<tr>
  <td class="header" align="center">
    <h1>Departamento de Matem&aacute;tica</h1>
  </td>
</tr>
<tr>
  <td align="center">
    <p>O documento foi inserido como modelo!</p>
    <br>
  </td>
</tr>
</table>
</body>
</html>
<?php
db_close($idconn);
?>
