<%@ Page Language="VB" AutoEventWireup="false" CodeFile="TRANS.aspx.vb" Inherits="EDIT_TRANS_TRANS" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>TES.Edit-Transection</title>
    <style>
        body{
            margin:0;
            padding:0;
            background-color:#eeeeee;
            color:#808080;
        }
        .header{
            background-color:white;
            padding-top:15px;
            box-shadow:0px 0px 15px #dddddd;
        }
        .header img { width:1024px; }
        .body{
            background-color:white;
            width:calc(1024px - 30px);
            margin:0 auto;
            box-shadow:0px 0px 15px #dddddd;
            padding:15px;
        }
        .text-center{
            text-align:center;
        }
        .text-right{
            text-align:right;
        }
        .text-left{
            text-align:left;
        }
        .hide{
            display:none;
        }
        input[type=text] {
            padding: 3px 10px;
            border:solid 1px #c3c3c3;
            color:#808080;
        }
        .box-input{
            display:inline-block;
        }
        .box-input .spn{
            font-size:8pt;
        }
        #dvGV1{
            height: 300px;
            overflow:auto;
            background-color:#dddddd;
            border:solid 1px #dddddd;
            padding-bottom:50px;
        }
        #gv1{
            font-size:9pt;
            border:none;
            background-color:#f8f8f8;
        }
        #gv1 th{
            background-color:#c3c3c3;
        }
        #gv1 th,td{
            padding:3px 5px;
        }
        #gv1 tr:hover td{
            background-color:#ff0000;
            color:white;
        }
        #gv1 tr:hover .gv1TextBox{
            background-color:#ff0000;
            color:white;
        }
        .gv1TextBox {
            border:none;
            color:black;
        }
        .gv1TextBox:focus {
            background-color:#ff0000;
            color:white;
        }
        .red{
            color:red;
            font-weight:bold;
            font-size:12pt;
        }
        .box-link{
            display:inline-block;
            padding: 5px 15px;
            border:solid 1px;
            text-decoration:none;
        }
        .spn-save{
            color:#0026ff;
            border-color:#0026ff;
            cursor:pointer;
        }
        .spn-back{
            color:red;
            border-color:red;
            cursor:pointer;
        }
    </style>
</head>
<body>
    <form id="form1" runat="server">
        <asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>
        <asp:UpdatePanel ID="UpdatePanel1" runat="server">
            <ContentTemplate>
                <div class="text-center header">
                    <img src="../../imgs/HEAD_TES01.jpg" />
                </div>
                <h2 class="text-center">แก้ไขรายการเก็บขนมูลฝอย</h2>
                <div class="body">
                    <div class="box-input">
                        <span class="spn">เลขที่บันทึก</span><br />
                        <asp:TextBox ID="txtDOC" runat="server" CssClass="text-center" AutoComplete="off" Width="105" ReadOnly="true" placeholder=""  Text="000000000"></asp:TextBox>
                    </div>
                    <div class="box-input">
                        <span class="spn">วันที่</span><br />
                        <asp:TextBox ID="txtDATE" runat="server" CssClass="text-center" AutoComplete="off" Width="105" ReadOnly="true" placeholder="" Text="01/01/2000"></asp:TextBox>
                    </div>
                    <div class="box-input">
                        <span class="spn">โรงพยาบาล</span><br />
                        <asp:TextBox ID="txtHOS" runat="server" CssClass="text-left" AutoComplete="off" Width="450" ReadOnly="true" placeholder="" Text="โรงพยาบาลธรรมศาสตร์เฉลิมพระเกียรติ"></asp:TextBox>
                    </div>
                    <div class="box-input">
                        <span class="spn">พนักงานขับรถ</span><br />
                        <asp:TextBox ID="txtDRIVER" runat="server" CssClass="text-left" AutoComplete="off" Width="230" ReadOnly="true" placeholder="" Text="นายตีบพิภพ ก้วนหล้า"></asp:TextBox>
                    </div>
                </div>
                <br />
                <div class="body">
                    <div id="dvGV1">
                        <asp:GridView ID="gv1" runat="server" AutoGenerateColumns="False">
                            <Columns>
                                <asp:BoundField DataField="ID" HeaderText="ID">
                                <HeaderStyle CssClass="hide" />
                                <ItemStyle CssClass="hide" />
                                </asp:BoundField>
                                <asp:BoundField DataField="SEQ" HeaderText="#" ItemStyle-CssClass="text-center" ItemStyle-Width="50"  >
                                <ItemStyle CssClass="text-center" Width="50px" />
                                </asp:BoundField>
                                <asp:BoundField DataField="QRCODE" HeaderText="คิวอาร์โค้ด" ItemStyle-CssClass="text-center" ItemStyle-Width="120" >
                                <ItemStyle CssClass="text-center" Width="120px" />
                                </asp:BoundField>
                                <asp:BoundField DataField="TANK_WEIGHT" HeaderText="นน.ถัง" ItemStyle-CssClass="text-right" ItemStyle-Width="100" >
                                <ItemStyle CssClass="text-right" Width="100px" />
                                </asp:BoundField>
                                <asp:TemplateField HeaderText="นน.มูลฝอย" ItemStyle-CssClass="text-right" ItemStyle-Width="100">
                                    <ItemTemplate>
                                        <asp:TextBox ID="txtWASTE_WEIGHT" type="number" AutoPostBack="true" CssClass="text-right gv1TextBox" Width="95" runat="server" Text='<%# Bind("WASTE_WEIGHT") %>' OnTextChanged="txtWASTE_WEIGHT_TextChanged"></asp:TextBox>
                                    </ItemTemplate>
                                    <ItemStyle CssClass="text-right" Width="100px" />
                                </asp:TemplateField>
                                <asp:BoundField DataField="TANK_WASTE_WEIGHT" HeaderText="นน.ถัง+มูลฝอย" >
                                <ItemStyle CssClass="text-right" Width="100px" />
                                </asp:BoundField>

                                <asp:BoundField DataField="WASTE_WEIGHT" HeaderText="WASTE_WEIGHT" >
                                <HeaderStyle CssClass="hide" />
                                <ItemStyle CssClass="hide" />
                                </asp:BoundField>

                            </Columns>
                        </asp:GridView>
                    </div>
                </div>
                <br />
                <div class="body text-right">
                    <div id="dvBTN_SAVE">
                        <script></script>
                        <span class="box-link spn-save" onclick="document.getElementById('dvBTN_SAVE').className = 'hide';document.getElementById('dvBTN_CONF_SAVE').className = 'text-center';" >บันทึกรายการ</span>
                        &nbsp;&nbsp;&nbsp;
                        <asp:LinkButton ID="lnkCANCEL" CssClass="box-link" runat="server" ForeColor="Red">ย้อนกลับ</asp:LinkButton>
                    </div>
                    <div id="dvBTN_CONF_SAVE" class="hide">
                        <asp:LinkButton ID="lnkSAVE" CssClass="box-link" runat="server">ยืนยัน (บันทึก 0 รายการ)</asp:LinkButton>
                        &nbsp;&nbsp;&nbsp;
                        <span class="box-link spn-back" onclick="document.getElementById('dvBTN_SAVE').className = '';document.getElementById('dvBTN_CONF_SAVE').className = 'hide';" >ย้อนกลับ</span>
                    </div>
                </div>

                <asp:HiddenField ID="hidCount" runat="server" />
            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>
