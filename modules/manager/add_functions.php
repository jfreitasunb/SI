<?php
  require_once("head_manager.php");

  if (isset($_GET['idmod']) && ctype_digit((string)$_GET['idmod']))
  {
     $idmod = (int)$_GET['idmod'];
     $can_write = isset($_SESSION['permission']) && (int)$_SESSION['permission'] === 2;

     $result = db_query("SELECT name FROM module WHERE idmodule = ?", array($idmod));
     $tab = db_fetch_array($result, 0);
     db_free_result($result);
     if (!$tab) {
       http_response_code(404);
       die(error("Módulo não encontrado."));
     }
?>
<html>
  <head>
    <meta charset="UTF-8">
    <link type="text/css" rel="stylesheet" href="../../global/grafic.css">
  </head>
  <body>
    <table class="big">
    <tr>
      <td class="header" align="center">
        <h1>Adi&ccedil;&atilde;o das funcionalidades</h1>
        para o m&oacute;dulo : <?php echo h($tab['name']); ?>
      </td>
    </tr>
    <tr>
      <td align="center">
      <font color="red" style="font-weight:bold">
<?php
         if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prec']) && (int)$_POST['prec'] === 51)
         {
              exige_escrita();

              $func_name = isset($_POST['name']) ? trim((string)$_POST['name']) : '';
              $func_url  = isset($_POST['url']) ? trim((string)$_POST['url']) : '';
              $add_btn   = isset($_POST['add']) ? (string)$_POST['add'] : '';

              if ($func_name === '' || $func_url === '')
                echo "INSER&Ccedil;&Atilde;O ANULADA : Informe todos os campos por favor.";
              elseif (strlen($func_name) > 60)
                echo "INSER&Ccedil;&Atilde;O ANULADA : O nome da fun&ccedil;&atilde;o deve ter no m&aacute;ximo 60 caracteres.";
              elseif (!manager_valid_func_url($func_url))
                echo "INSER&Ccedil;&Atilde;O ANULADA : URL inv&aacute;lida para a funcionalidade.";
              else
              {
                $result = db_query(
                  "SELECT 1 FROM functions WHERE idmodule = ? AND funcname = ?",
                  array($idmod, $func_name)
                );
                $count = db_num_rows($result);
                db_free_result($result);

                if ($count != 0)
                  echo "INSER&Ccedil;&Atilde;O ANULADA : j&aacute; existe uma fun&ccedil;&atilde;o com este nome. Escolha um outro nome, ou utilize a interface de modifica&ccedil;&atilde;o.";
                else
                {
                  db_query(
                    "INSERT INTO functions (idmodule, funcname, funcurl) VALUES (?, ?, ?)",
                    array($idmod, $func_name, $func_url)
                  );
                  if ($add_btn === "adicionar")
                    echo "Inser&ccedil;&atilde;o da funcionalidade efetuada com sucesso.";
                  if ($add_btn === "adicionar/sair")
                  {
?>
                     <script type="text/javascript">
                       if (opener && opener.location) { opener.location.reload(); }
                       window.close();
                     </script>
<?php
                  }
                }
              }
         }
         else
           echo "&nbsp;";

        $modul = new c_module();
        $modul->get_module($idmod);
?>
      </font>
      </td>
    </tr>
    <tr>
      <td>
        <table class="form" align="center">
          <tr>
            <td colspan="2" class="header" align="center">
              Funcionalidades existentes :
            </td>
          </tr>
          <tr>
            <td align="center">
              <b>Nome da fun&ccedil;&atilde;o :</b>
            </td>
            <td align="center">
              <b>Url desta fun&ccedil;&atilde;o :</b>
            </td>
          </tr>
<?php
   if (empty($modul->funcarray))
     echo "<tr><td colspan=\"2\">N&atilde;o h&aacute; fun&ccedil;&otilde;es existentes neste m&oacute;dulo.</td></tr>";
   else
   {
     foreach ($modul->get_func() as $array)
     {
?>
       <tr>
         <td>
           <input type="text" size="30" maxlength="60" readonly value="<?php echo h($array[0]); ?>" name="funcname[]">
         </td>
         <td>
           <input type="text" size="40" maxlength="100" readonly value="<?php echo h($array[1]); ?>" name="funcurl[]">
         </td>
       </tr>
<?php
     }
   }
?>
          </table>
      </td>
    </tr>
    <tr>
      <td>
        <form method="POST" action="add_functions.php?idmod=<?php echo $idmod; ?>">
          <input type="hidden" name="prec" value="51">
          <table class="form" align="center">
          <tr>
            <td class="header" align="center" colspan="2">
               Formul&aacute;rio de adi&ccedil;&atilde;o :
            </td>
          </tr>
          <tr>
            <td>
              Nome da funcionalidade :
            </td>
            <td>
              <input type="text" size="50" maxlength="60" name="name">
            </td>
          </tr>
          <tr>
            <td>
              Url da p&aacute;gina :
            </td>
            <td>
              <input type="text" size="50" maxlength="100" name="url">
            </td>
          </tr>
<?php
          if ($can_write)
          {
?>
          <tr>
            <td colspan="2" align="center">
              <input type="submit" value="adicionar" name="add">
              <input type="submit" value="adicionar/sair" name="add">
            </td>
          </tr>
<?php
          }
?>
          </table>
        </form>
      </td>
    </tr>
    <tr>
      <td align="center">
        <input type="button" value="sair" onclick="if (opener && opener.location) { opener.location.reload(); } window.close();">
      </td>
    </tr>
    </table>
  </body>
</html>
<?php
  }
  else
  {
    error("Acesso inválido a esta página. Utilize a interface do módulo para acessá-la.");
  }
  db_close($idconn);
?>
