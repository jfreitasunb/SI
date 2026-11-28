<?php
  require("head_conta_SI.php");

  $query = "select ad.login, u.coduser, u.name, u.firstname from users u, admin ad where u.coduser=ad.coduser and ad.login<>'root' order by u.name, u.firstname";
  $result = db_query($query, array());
  $nb_enreg = db_num_rows($result);
  $selected_us = isset($_GET['US']) ? (string)$_GET['US'] : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <base target="coluna2">
  <link type="text/css" rel="stylesheet" href="../../global/grafic.css?v=<?php echo (int)@filemtime(__DIR__ . '/../../global/grafic.css'); ?>">
  <style>
    html, body {
      margin: 0;
      padding: 0;
      height: 100%;
      background: var(--si-surface-muted, #f7f9fc);
    }

    .si-conta-toolbar {
      min-height: 100%;
      padding: 16px 24px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: center;
      gap: 12px;
    }

    .si-conta-toolbar label {
      font-weight: 600;
      color: var(--unb-blue, #003366);
      font-size: 14px;
      white-space: nowrap;
    }

    .si-conta-toolbar select {
      min-width: 280px;
      max-width: 460px;
      width: 100%;
      flex: 1 1 280px;
    }
  </style>
</head>
<body>
  <form method="POST" name="utilisateur" action="coluna2.php" target="coluna2" class="si-conta-toolbar">
    <label for="conta-user-select">Selecione um usuário:</label>
    <select id="conta-user-select" name="login">
<?php
    for ($i = 0; $i < $nb_enreg; $i++)
    {
       $tab = db_fetch_array($result, $i);
       echo "      <option value=\"" . h($tab['login']) . "\"";
       if ($selected_us !== '' && $selected_us == (string)$tab['coduser']) {
           echo " selected";
       }
       echo ">" . h(trim($tab['name'] . ' ' . $tab['firstname'])) . " (" . h($tab['login']) . ")</option>\n";
    }
?>
    </select>
    <input type="submit" value="Selecionar">
  </form>
</body>
</html>
<?php
  db_close($idconn);
?>
