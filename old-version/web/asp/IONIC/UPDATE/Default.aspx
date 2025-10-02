<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default.aspx.vb" Inherits="IONIC_UPDATE_Default" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>TES.UPDATE</title>
    <style>
        body{
            margin:0;
            padding:15px;
            background:#f8f8f8;
        }
        td{
            padding:5px 10px;
        }
        .box-1{
            border:solid 1px #efefef;
            padding:3px 8px;
        }
        .box-gv1{
            /*height:350px;
            overflow:auto;*/
            background-color:white;
            border:solid 1px #efefef;
            padding-bottom:150px;
            border:solid 1px #efefef;
        }
        .inline{
            display:inline-block;
        }
        .HIDE{
            display:none;
        }
        .btn{
            padding: 15px 25px;
            border:none;
            width:200px;
        }
    </style>
    <script>
        function colorRED(id) {
            var txt = document.getElementById(id);
            if (txt.value == '') { txt.style.color = 'black'; }
            else { txt.style.color = 'red'; }
        }
    </script>
</head>
<body>
    <form id="form1" runat="server">
        <asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>
        <asp:UpdatePanel ID="UpdatePanel1" runat="server" >
            <ContentTemplate>
                <div style="width:1100px;margin:0 auto;">
                    <div style="background-color:white;">
                        <img src="../../imgs/HEAD_TES01.jpg" />
                    </div>
                    <h3>
                        <asp:DropDownList ID="cboACTION" runat="server" Font-Size="16" Font-Bold="true" Width="500" AutoPostBack="true">
                            <%--<asp:ListItem Value="UPDATE_ORDER">อัพเดทรายการ-วันที่เก็บขน</asp:ListItem>--%>
                            <asp:ListItem Value="UPDATE_HOSPITAL">อัพเดทโรงพยาบาล (แอพเก่า z.com)</asp:ListItem>
                        </asp:DropDownList>
                    </h3>
                    <asp:Panel ID="Panel1" runat="server" CssClass="box-gv1" Height="300px" ScrollBars="Auto">
                        <asp:GridView ID="gv1" runat="server" AutoGenerateColumns="False">
                            <Columns>
                                <asp:BoundField DataField="ord_date" HeaderText="วันที่เดิม" />
                                <asp:BoundField DataField="ord_id" HeaderText="เลขที่บันทึก" />
                                <asp:BoundField DataField="ref_doc" HeaderText="เลขที่อ้างอิง" />
                                <asp:TemplateField HeaderText="วันที่ใหม่" >
                                    <ItemTemplate>
                                        <asp:TextBox ID="txtDATE" CssClass="box-1" type="date" runat="server"></asp:TextBox>
                                    </ItemTemplate>
                                </asp:TemplateField>
                            </Columns>
                        </asp:GridView>
                        <asp:GridView ID="gv2" runat="server" AutoGenerateColumns="False">
                            <Columns>
                                <asp:BoundField DataField="hospital_id" HeaderText="ไอดี" />
                                <asp:BoundField DataField="hospital_name" HeaderText="ชื่อโรงพยาบาล" />
                                <asp:TemplateField HeaderText="สาย">
                                    <ItemTemplate>
                                        <asp:TextBox ID="txtZONE" runat="server" CssClass="box-1" Width="50" Text='<%# Bind("zone_id")%>'></asp:TextBox>
                                    </ItemTemplate>
                                </asp:TemplateField>
                                <asp:TemplateField HeaderText="รหัสลูกค้า">
                                    <ItemTemplate>
                                        <asp:TextBox ID="txtHOS_CODE" runat="server" CssClass="box-1" Width="65" Text='<%# Bind("hospital_code") %>'></asp:TextBox>
                                    </ItemTemplate>
                                </asp:TemplateField>
                            </Columns>
                        </asp:GridView>
                    </asp:Panel>
                    <div style="text-align:left;padding:15px;margin-top:25px;background-color:white;">
                        <input id="btnSAVE" type="button" class="btn" value="บันทึกข้อมูล" onclick="document.getElementById('btnSAVE').className = 'HIDE'; document.getElementById('btnCONF').className = 'btn'; document.getElementById('btnCANCEL').className = 'btn';" />
                        <input id="btnCANCEL" type="button" class="HIDE" value="ยกเลิกการบันทึก" style="background-color:red;color:white" onclick="document.getElementById('btnSAVE').className = 'btn'; document.getElementById('btnCONF').className = 'HIDE'; document.getElementById('btnCANCEL').className = 'HIDE';" />
                        <input id="btnCONF" type="button" class="HIDE" value="ยืนยันบันทึกข้อมูล" style="background-color:green;color:white" onclick="document.getElementById('btnSAVE').className = 'HIDE'; document.getElementById('btnCONF').className = 'HIDE'; document.getElementById('btnCANCEL').className = 'HIDE'; document.getElementById('lnkSAVE').click()" />
                        <asp:LinkButton ID="lnkSAVE" runat="server"></asp:LinkButton>
                        <asp:Label ID="lblERR" runat="server" ForeColor="Red" Text=""></asp:Label>
                    </div>
                </div>
            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>
