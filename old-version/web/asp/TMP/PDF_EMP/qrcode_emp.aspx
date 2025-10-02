<%@ Page Language="vb" AutoEventWireup="false" CodeBehind="qrcode_emp.aspx.vb" Inherits="PDF.WebForm3" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>T.E.S.GROUP</title>

<style>
#parent {display: table;width:100%; color:#f3f3f3}
#child {
    display: table-cell;
    height:90vh;
    vertical-align: middle;
    text-align:center;
}
</style>

</head>
<body>
    <form id="form1" runat="server">

                    
        <table style='width:21cm; display:none;'>
            <tr>
                <td class='td-user-img'><div class='dv-user-img'><img src='#'/></div> </td>
                <td class='td-user-detail'>
                    <table>
                        <tr><td>รหัสพนักงาน</td><td>data</td></tr>
                        <tr><td>รหัสพนักงาน</td><td>data</td></tr>
                        <tr><td>รหัสพนักงาน</td><td>data</td></tr>
                        <tr><td>รหัสพนักงาน</td><td style="">data</td></tr>
                    </table>
                </td>
                <td class='td-qrcode'>5555</td>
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
