<%@ Page Language="vb" AutoEventWireup="false" CodeFile="qrcode.aspx.vb" Inherits="WebForm9" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>T.E.S.GROUP</title>

<style>
#parent {display: table;width:100%;}
#child {
    display: table-cell;
    height:90vh;
    vertical-align: middle;
    text-align:center; 
}
/*table {border-collapse: collapse;} td {border:solid 1px #ededed;padding:0px; height:5.8cm; width:5.22cm;} img {width:100px;} .center {text-align:center;} .title-1 {font-weight:bold;font-size:16pt;} .detail-1 {font-weight:bold;font-size:13pt;padding-top:10px;}*/
</style>


</head>
<body>
    <form id="form1" runat="server">



        <style>table {border-collapse: collapse;} td {border:solid 1px #d9d9d9;padding:0px; height:7.423cm; width:6.94cm;} img {width:200px;} .center {text-align:center;} .title-1 {font-weight:bold;font-size:16pt;} .detail-1 {font-weight:bold;font-size:13pt;padding-top:10px;}</style>

         <table style='display:none;'>
            <tr>
                <td>
                    <div class='center'>
                        <div class='title-1'>T.E.S.GROUP</div>
                        <img src="qrcodes/01-0000010.png" />
                        <div class='detail-1'>01-0000010</div>
                    </div>
                </td>
            </tr>
        </table>










        <div id="parent">
            <div id="child">
                <h1 style="color:red;text-shadow: 3px 10px 8px black;">NO DATA !!!</h1>
            </div>
        </div>


        
    </form>
</body>
</html>

