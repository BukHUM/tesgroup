<%@ Page Language="VB" AutoEventWireup="false" CodeFile="listqrcode.aspx.vb" Inherits="PDF_SMLL_listqrcode" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title></title>
    <style>
        #gv1 {
            width: 300px;
            margin: 0 auto;
            font-size:9pt;
        }
        th{
            font-size:12pt;
            padding:10px 0px; 
        }
        .chk1{
            zoom:1.5;
        }
    </style>
</head>
<body>
    <form id="form1" runat="server">
    <div>
                <div style="text-align:center">
                    <img id="imgLOGO" src="../imgs/HEAD_TES01.jpg" />
                    <h1 >Thai Environment System Group</h1>
                    <h2 >PRINT QRCODE</h2>
                    <p>
                        <asp:DropDownList ID="cboQR_PRE_FIX" runat="server" DataTextField="qrcode_pre_fix_name" DataValueField="qrcode_pre_fix_id" AutoPostBack="true" Font-Size="16pt"></asp:DropDownList>
                        &nbsp;-
                        <asp:DropDownList ID="cboSIZE" runat="server" Font-Size="16pt">
                            <asp:ListItem Value="3">3 ดวง</asp:ListItem>
                            <asp:ListItem Value="4">4 ดวง</asp:ListItem>
                            <asp:ListItem Value="6">6 ดวง</asp:ListItem>
                        </asp:DropDownList>
                    </p>
                    <p>
                        <asp:LinkButton ID="lnkPRINT" runat="server">พิมพ์คิวอาร์โค้ด</asp:LinkButton>
                    </p>
                </div> 
        <h3 style="text-align:center">
            รายการคิวอาร์โค้ด
        </h3>
        <div style="text-align:center">
            <asp:GridView ID="gv1" runat="server" AutoGenerateColumns="False">
                <Columns>
                    <asp:BoundField DataField="no" HeaderText="#" />
                    <asp:BoundField DataField="qrcode" HeaderText="คิวอาร์โค้ด" />
                    <asp:TemplateField>
                        <ItemTemplate>
                            <asp:CheckBox CssClass="chk1" ID="chk1" runat="server" />
                        </ItemTemplate>
                    </asp:TemplateField>
                </Columns>
            </asp:GridView>
        </div>   
    </div>
    </form>
</body>
</html>
