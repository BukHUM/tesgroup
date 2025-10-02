<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default.aspx.vb" Inherits="EDIT_CONF_Default" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>TES.UPDATE-TANK</title>
    <style>
        .center {
            text-align:center;
        }
        #gv1{
            width: 650px;
            margin:0 auto;
        }
        #gv1 td{
            border:solid 1px #f3f3f3;
        }
        .HIDE{
            display:none;
        }
    </style>
</head>
<body>
    <form id="form1" runat="server">
        <asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>
        <asp:UpdatePanel ID="UpdatePanel1" runat="server">
            <ContentTemplate>
                <div style="text-align:center;">
                    <img src="../../imgs/HEAD_TES01.jpg" />
                </div>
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

                    <br />
                    <hr />

                    <div>
                        <h3 class="center">รายการถังที่ต้องการเปลี่ยนแปลงข้อมูล</h3>
                        <p class="center">
                            เลขที่ TN_ID:
                            <asp:TextBox ID="txtTN_ID" type="number" runat="server"></asp:TextBox>
                        </p>
                        <asp:GridView ID="gv1" runat="server" AutoGenerateColumns="False">
                            <Columns>
                                <asp:BoundField DataField="ID" HeaderText="ROWID" HeaderStyle-CssClass="HIDE" ItemStyle-CssClass="HIDE"/>
                                <asp:BoundField DataField="DATA_TYPE" HeaderText="DATA_TYPE" HeaderStyle-CssClass="HIDE" ItemStyle-CssClass="HIDE"/>
                                <asp:BoundField DataField="DATA_ID" HeaderText="DATA_ID" HeaderStyle-CssClass="HIDE" ItemStyle-CssClass="HIDE"/>
                                <asp:BoundField DataField="NO" HeaderText="NO" />
                                <asp:BoundField DataField="QR_ID" HeaderText="QRID" />
                                <asp:BoundField DataField="QRCODE" HeaderText="QRID" />
                                <asp:BoundField DataField="OLD_POS" HeaderText="ที่ตั้งเดิม"/>
                                <asp:BoundField DataField="DATA_NAME" HeaderText="ขอลงที่ตั้งใหม่" />
                                <asp:BoundField DataField="UPDATED_AT1" HeaderText="วันที่ร้องขอ"/>
                            </Columns>
                        </asp:GridView>
                    </div>

                </asp:Panel>
            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>
