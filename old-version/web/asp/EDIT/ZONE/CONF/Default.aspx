<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default.aspx.vb" Inherits="EDIT_ZONE_CONF_Default" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>TES.UPDATE-TANK</title>
    <style>
        .center {
            text-align:center;
        }
    </style>
</head>
<body>
    <form id="form1" runat="server">
        <asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>
        <asp:UpdatePanel ID="UpdatePanel1" runat="server">
            <ContentTemplate>
                <h1 class="center">Thai Environment System Group</h1>
                <h2 class="center">UPDATE TANK</h2>
                <div class="center">
                    <asp:DropDownList ID="cboSEL" runat="server" AutoPostBack="True">
                        <asp:ListItem>-</asp:ListItem>
                        <asp:ListItem>ยกเลิกทั้งหมด</asp:ListItem>
                        <asp:ListItem>ยืนยันเปลี่ยนแปลงข้อมูล</asp:ListItem>
                    </asp:DropDownList>
                    &nbsp;&nbsp;
                    <asp:LinkButton ID="lnkUPDATE" runat="server">UPDATE</asp:LinkButton>
                </div>
                <asp:Panel ID="pn1" Visible="false" CssClass="center" runat="server">
                    <br />
                    <br />
                    <h1>Confirm update data ?</h1>
                    <h3>
                        <asp:LinkButton ID="lnkSAVE" ForeColor="Red" runat="server">CONFIRM</asp:LinkButton>
                    </h3>
                    <div>
                        <asp:Label ID="lblAlert" runat="server" Text=""></asp:Label>
                    </div>
                </asp:Panel>
            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>
