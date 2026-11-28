<?php
  require_once("head_manager.php");

  $can_write = isset($_SESSION['permission']) && (int)$_SESSION['permission'] === 2;
  $is_root   = $can_write && isset($_SESSION['login']) && $_SESSION['login'] === 'root';

  $idmod = null;
  if (isset($_GET['idmod']) && ctype_digit((string)$_GET['idmod'])) {
    $idmod = (int)$_GET['idmod'];
  } elseif (isset($_POST['idmod']) && ctype_digit((string)$_POST['idmod'])) {
    $idmod = (int)$_POST['idmod'];
  }
?>
<html>
  <head>
    <meta charset="UTF-8">
    <link type="text/css" rel="stylesheet" href="../../global/grafic.css">
    <script type="text/javascript">
    function champsok()
    {
      if (document.forms["formu"].mod_name.value.length == 0)
      {
         alert("Informar o nome do módulo obrigatoriamente.");
         document.forms["formu"].mod_name.focus();
         return false;
      }
      if (document.forms["formu"].mod_url.value.length == 0)
      {
         alert("Informar o diretório do módulo obrigatoriamente.");
         document.forms["formu"].mod_url.focus();
         return false;
      }
      if (document.forms["formu"].descr.value.length == 0)
      {
         alert("Informar a descrição do módulo obrigatoriamente.");
         document.forms["formu"].descr.focus();
         return false;
      }
      return true;
    }

    function supprFunc(funcName)
    {
      if (confirm("Confirma a remoção desta funcionalidade?")) {
        var f = document.getElementById("form_delete_func");
        f.elements["idfunc"].value = funcName;
        f.submit();
      }
      return false;
    }

    function supprModule()
    {
      if (confirm("Confirma a remoção definitiva deste módulo e de todas as suas funcionalidades e permissões?")) {
        document.getElementById("form_delete_module").submit();
      }
      return false;
    }
    </script>
  </head>
  <body>
    <table class="big">
<?php
      if ($idmod !== null)
      {
         $modul = new c_module();
         if (!$modul->get_module($idmod)) {
           http_response_code(404);
           die(error("Módulo não encontrado."));
         }

         if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['manager_action']))
         {
           if ($_POST['manager_action'] === 'delete_module')
           {
             exige_escrita();
             if (!$is_root) {
               http_response_code(403);
               die(error("Apenas o usuário root pode remover módulos."));
             }
             if ($idmod <= 0) {
               http_response_code(400);
               die(error("Não é permitido remover este módulo."));
             }
             $modul->suppr_module();
?>
             <script type="text/javascript">
               document.location.href="../../index.php";
             </script>
<?php
             db_close($idconn);
             exit;
           }

           if ($_POST['manager_action'] === 'delete_func')
           {
             exige_escrita();
             $func_to_delete = isset($_POST['idfunc']) ? (string)$_POST['idfunc'] : '';
             if ($func_to_delete !== '') {
               $modul->suppr_func($func_to_delete);
             }
           }
         }
?>
    <tr>
      <td colspan="4" class="header" align="center">
        <h1>Modifica&ccedil;&atilde;o do m&oacute;dulo "<?php echo h($modul->get_name()); ?>"</h1>
      </td>
    </tr>
    <tr>
      <td align="center">
        <form name="formu" method="POST" action="validmodifmodule.php" onsubmit="return champsok()">
        <input type="hidden" name="modid" value="<?php echo (int)$modul->get_idmodule(); ?>">
        <fieldset>
          <legend>&nbsp;Dados sobre o m&oacute;dulo&nbsp;</legend>
          <table class="form" align="center">
          <tr>
            <td class="header" align="center" colspan="2">
              Dados relativos ao m&oacute;dulo :
            </td>
          </tr>
          <tr>
            <td>
              Nome do M&oacute;dulo :
            </td>
            <td>
              <input maxlength="60" type="text" size="40" <?php if (!$can_write) echo 'readonly'; ?> name="mod_name" value="<?php echo h(isset($_POST['mod_name']) ? $_POST['mod_name'] : $modul->get_name()); ?>">
            </td>
          </tr>
          <tr>
            <td>
               Diret&oacute;rio que cont&eacute;m o M&oacute;dulo :
            </td>
            <td>
              <input maxlength="60" type="text" size="40" <?php if (!$can_write) echo 'readonly'; ?> name="mod_url" value="<?php echo h(isset($_POST['mod_url']) ? $_POST['mod_url'] : $modul->get_url()); ?>">
            </td>
          </tr>
          <tr>
            <td>
               Descri&ccedil;&atilde;o do m&oacute;dulo :
            </td>
          </tr>
          <tr>
            <td colspan="2">
               <textarea onblur="if(this.value.length>=300){alert('Este campo é limitado a 300 caracteres.');this.focus();}" style="font-family: arial;font-size: 11px" name="descr" cols="60" rows="5" <?php if (!$can_write) echo 'readonly'; ?>><?php echo h(isset($_POST['descr']) ? $_POST['descr'] : $modul->get_descr()); ?></textarea>
            </td>
          </tr>
          </table>
          <br>
          <table class="form" align="center">
          <tr>
            <td colspan="3" class="header" align="center">
              Funcionalidades do M&oacute;dulo :
            </td>
          </tr>
          <tr>
            <td align="center">
              <b>Nome da fun&ccedil;&atilde;o :</b>
            </td>
            <td align="center">
              <b>Url desta fun&ccedil;&atilde;o :</b>
            </td>
            <td></td>
          </tr>
<?php
   if (empty($modul->funcarray))
     echo "<tr><td colspan=\"3\">N&atilde;o h&aacute;, por enquanto, fun&ccedil;&otilde;es associadas a este m&oacute;dulo.</td></tr>";
   else
   {
     $yan = 0;
     foreach ($modul->get_func() as $array)
     {
       $val_name = isset($_POST['tabname'][$yan]) ? $_POST['tabname'][$yan] : $array[0];
       $val_url  = isset($_POST['taburl'][$yan])  ? $_POST['taburl'][$yan]  : $array[1];
?>
       <tr>
         <td>
           <input type="text" size="30" maxlength="60" <?php if (!$can_write) echo 'readonly'; ?> value="<?php echo h($val_name); ?>" name="funcname[]">
         </td>
         <td>
           <input type="text" size="40" maxlength="100" <?php if (!$can_write) echo 'readonly'; ?> value="<?php echo h($val_url); ?>" name="funcurl[]">
         </td>
         <td>
<?php if ($can_write) { ?>
           <a href="#" onclick="return supprFunc(<?php echo js_str($array[0]); ?>);">Suprimir</a>
<?php } ?>
         </td>
       </tr>
<?php
       $yan += 1;
     }
   }
?>
          </table>
        </fieldset>
        <br>
        <div>
          <?php if ($can_write) { ?>
            <input type="submit" value="Modificar">
          <?php } ?>
          <input type="button" name="rights" value="Permiss&otilde;es" onclick="window.open('modif_rights.php?idmod=<?php echo $idmod; ?>','pop1','width=600,height=600');">
          <input type="button" name="New Functions" value="Novas Fun&ccedil;&otilde;es" onclick="window.open('add_functions.php?idmod=<?php echo $idmod; ?>','pop1','width=510,height=560');">
          <?php if ($is_root && $idmod > 0) { ?>
            <input type="button" name="Suprimir" value="Suprimir" onclick="return supprModule();">
          <?php } ?>
        </div>
        </form>
        <?php if ($can_write) { ?>
        <form id="form_delete_func" method="POST" action="modif_module.php?idmod=<?php echo $idmod; ?>" style="display:none;">
          <input type="hidden" name="manager_action" value="delete_func">
          <input type="hidden" name="idmod" value="<?php echo $idmod; ?>">
          <input type="hidden" name="idfunc" value="">
        </form>
        <?php } ?>
        <?php if ($is_root && $idmod > 0) { ?>
        <form id="form_delete_module" method="POST" action="modif_module.php?idmod=<?php echo $idmod; ?>" style="display:none;">
          <input type="hidden" name="manager_action" value="delete_module">
          <input type="hidden" name="idmod" value="<?php echo $idmod; ?>">
        </form>
        <?php } ?>
      </td>
    </tr>
<?php
      }
      else
      {
        $result1 = db_query("SELECT idmodule, name FROM module ORDER BY name");
        $count1 = db_num_rows($result1);
?>
     <tr>
        <td align="center" class="header" colspan="2">
          <h1>Modifica&ccedil;&atilde;o de m&oacute;dulo</h1>
        </td>
    </tr>
    <tr>
      <td align="center">
        <b>Selecionar o m&oacute;dulo a ser modificado :</b>
      </td>
      <td>
        <select onchange="if (this.value !== '') { document.location.href='modif_module.php?idmod='+encodeURIComponent(this.value); }">
          <option value="">Selecionar um m&oacute;dulo</option>
<?php
          for ($i = 0; $i < $count1; $i++)
          {
            $array = db_fetch_array($result1, $i);
            echo "<option value=\"".(int)$array['idmodule']."\">".h($array['name'])."</option>";
          }
          db_free_result($result1);
?>
          </select>
      </td>
    </tr>
<?php
      }
?>
    </table>
  </body>
</html>
<?php
  db_close($idconn);
?>
