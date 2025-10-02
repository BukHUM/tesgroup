<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default.aspx.vb" Inherits="EDIT_ZONE_Default" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
  <title>TES. Edit Zone</title>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" />
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <style>
        #gv1 {
            margin: 0 auto;
            font-size:10pt;
        }
        .box-body {
            width: 800px;
            margin: 0 auto;
        }
        .txt {
            display:inline-block;
            width: 200px;
            text-align:right;
            padding-right:15px;
        }
        #cboHOS {
            width: 550px;
        }
        #cboONSITE {
            width: 150px;
        }
        .box-body div {
            padding: 8px 0px;
        }
        .box-data{
            position:absolute;
            top:0;
            left:0;
            width:100%;
            min-height:100vh;
            z-index: 99;
            margin-bottom:150px;
            background:white;
        }
        .bg1 {
            position:fixed;
            /*background:white;*/
            background:#eeeeee;
            top:0;
            left:0;
            width:100%;
            z-index:9;
            padding: 25px 0px;
            box-shadow:0px 0px 15px #ebebeb;
            border-bottom:solid 1px #ebebeb;
        }
        .bg2 {
            background:#d1d1d1;
        }
        #lstHOS {
            margin-top: 3px;
            width:500px;
        }
        #txtHOS{
            width:500px;
        }
        .dv-lstHOS {
            display:inline-block;
        }
        .HIDE{
            display:none;
        }
        #dvLOAD{
            position:fixed;
            top:0;
            left:0;
            z-index:99;
            width:100%;
            height:100vh;
            padding-top:20%;
            background:rgba(0, 0, 0, 0.8);
            text-align:center;
        }
        #dvLOAD img {
            width: 250px;
        }
        #cboGROUPNAME{
            width:500px;
        }
        #txtGROUPNAME{
            width:500px;
        }
        .lnk{
            cursor:pointer;
            color:#0094ff;
            text-decoration:underline;
        }
    </style>
    <script>
        function lstHOS_dblClick() {
            document.getElementById("hidHOS").value = document.getElementById("lstHOS").value;
            document.getElementById("lnkListHOSClick").click();
        }
        function txtSEARCH_onchange() {
            document.getElementById("hidSEARCH").value = document.getElementById("txtSEARCH").value;
            document.getElementById("lnkSEARCH").click();
        }
        function LOADING() {
            document.getElementById("dvLOAD").className = "";
        }
        function txtGROUPNAME_onchange() {
            document.getElementById("lnkSEARCH_GROUPNAME").click();
        }
        function show_table_qrcode() {
            document.getElementById('dvGV1').className = "box-body box-data";
        }
    </script>
</head>
<body>
    <form id="form1" runat="server">
        <asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>
        <asp:UpdatePanel ID="UpdatePanel1" runat="server">
            <ContentTemplate>
                <div class="bg1">
                    <div class="text-center">
                        <h1>แก้ไขสาย</h1>
                    </div>
                    <div class="box-body">

                        <div style="background:#e1e1e1; padding:15px;">
                            <div>
                                <span class="txt">คิวอาร์โค้ด :</span>
                                    <asp:Label ID="lblQRCODE" runat="server" Text="01-XXXXXXX"></asp:Label>
                                    &nbsp;&nbsp;&nbsp;
                                    <asp:LinkButton ID="lnkSHOW_dvGV1" CssClass="lnk" runat="server">เรียกดูคิวอาร์โค้ด</asp:LinkButton>
                            </div>
                            <div>
                                <span class="txt">ผู้ครอบครอง / เจ้าของถัง :</span>
                                <asp:TextBox ID="txtHOS" autocomplete="off" AutoPostBack="true"  runat="server"></asp:TextBox>
                                <br />
                                <span class="txt">
                                    <asp:Label ID="lblHOSID" runat="server" Text=""></asp:Label>
                                    <br /><br /><br /><br />
                                </span>
                                <%--<div ondblclick="lstHOS_dblClick()" class="dv-lstHOS">--%>
                                <div class="dv-lstHOS">
                                    <asp:ListBox ID="lstHOS" runat="server" DataTextField="HOSPITAL_NAME" DataValueField="ID"></asp:ListBox>
                                    <asp:HiddenField ID="hidHOS" runat="server" />
                                    <asp:LinkButton ID="lnkListHOSClick" runat="server"></asp:LinkButton>
                                </div>
                            </div>
                            <div>
                                <span class="txt">สาย :</span>
                                <asp:DropDownList ID="cboONSITE" runat="server" DataTextField="ZONE_ID" DataValueField="ZONE_ID"></asp:DropDownList>
                            </div>
                            <div class="text-right">
                                <asp:LinkButton ID="lnkSAVE" runat="server">บันทึกข้อมูล</asp:LinkButton>
                                &nbsp;&nbsp;&nbsp;
                                <asp:LinkButton ID="lnkCANCEL" ForeColor="Red" runat="server">เคลียร์ตั้งค่า</asp:LinkButton>
                            </div>
                        </div>

                        <br />


                        <div style="background:#e1e1e1; padding:15px;">
                            <br />
                            <h4 class="text-center">ตั้งค่าสถานะปัจจุบัน (ถังอยู่ที่โรงพยาลหรือโรงเผา)</h4>
                            <div>
                                <span class="txt">โรงพยาบาล / โรงเผา :</span>
                                <asp:DropDownList ID="cboGROUPTYPE" runat="server" AutoPostBack="True" >
                                    <asp:ListItem>-</asp:ListItem>
                                    <asp:ListItem>โรงพยาบาล</asp:ListItem>
                                    <asp:ListItem>โรงเผา</asp:ListItem>
                                </asp:DropDownList>
                                <div>
                                    <span class="txt">ชื่อสถานที่ :</span>
                                    <asp:TextBox ID="txtGROUPNAME" runat="server"></asp:TextBox>
                                    <asp:LinkButton ID="lnkSEARCH_GROUPNAME" runat="server"></asp:LinkButton>
                                </div>
                                <div>
                                    <span class="txt"><asp:Label ID="lblGROUPID" runat="server" Text=""></asp:Label>
                                        <br /><br /><br /><br />
                                    </span>
                                    <asp:ListBox ID="cboGROUPNAME" runat="server" AutoPostBack="true" DataTextField="GROUP_NAME" DataValueField="ID"></asp:ListBox>
                                </div>
                                <div class="text-right">
                                    <asp:Label ID="lblRES_STATUS" ForeColor="Red" runat="server" Text=""></asp:Label> &nbsp;&nbsp;&nbsp;
                                    <asp:LinkButton ID="lnkSAVE_STATUS"  runat="server">บันทึกข้อมูล</asp:LinkButton>
                                    &nbsp;&nbsp;&nbsp;
                                    <asp:LinkButton ID="lnkCANCEL_STATUS" ForeColor="Red" runat="server">เคลียร์ตั้งค่า</asp:LinkButton>
                                </div>
                            </div>
                        </div>




                        <asp:Panel ID="pn1" runat="server" Visible="false">
                            <h1>
                                <asp:Label ID="lblRES" runat="server" Text=""></asp:Label>
                            </h1>
                        </asp:Panel>
                    </div>
                </div>
                <asp:Panel ID="dvGV1" runat="server" Visible="false">
                    <div class="box-data box-body">
                        <h1 class="text-center">ข้อมูลคิวอาร์โค้ด</h1>
                        <br />
                        <div class="box-body">
                            ค้นหาคิวอาร์โค้ด : <asp:TextBox ID="txtSEARCH" autocomplete="off" runat="server"></asp:TextBox>
                        </div>
                        <asp:GridView ID="gv1" runat="server" CssClass="box-body"  AutoGenerateColumns="False">
                            <Columns>
                                <asp:BoundField DataField="hospital_id" HeaderText="HOS ID" ItemStyle-CssClass="text-center HIDE" headerStyle-CssClass="text-center HIDE" />
                                <asp:BoundField DataField="ID" HeaderText="เลขที่บันทึก" ItemStyle-CssClass="text-center" headerStyle-CssClass="text-center" />
                                <asp:BoundField DataField="QRCODE" HeaderText="คิวอาร์โค้ด" ItemStyle-CssClass="text-center" headerStyle-CssClass="text-center"/>
                                <asp:BoundField DataField="hospital_name" HeaderText="ผุ้ครอบครอง / เจ้าของ" headerStyle-CssClass="text-center"/>
                                <asp:BoundField DataField="onsite" HeaderText="สาย" ItemStyle-CssClass="text-center" headerStyle-CssClass="text-center"/>
                                <asp:TemplateField>
                                    <ItemTemplate>
                                        <asp:LinkButton ID="lnkEDIT" runat="server" OnClick="lnkEDIT_Click">แก้ไข</asp:LinkButton>
                                    </ItemTemplate>
                                </asp:TemplateField>
                            </Columns>
                        </asp:GridView>

                        <div style="position:fixed;top:30px;right:30px;">
                            <asp:LinkButton ID="lnkCLOSE_dvGV1" ForeColor="Red" Font-Bold="true" runat="server">X close</asp:LinkButton>
                        </div>
                    </div>
                </asp:Panel>

                <div id="dvLOAD" class="HIDE">
                    <img src="../../imgs/Loading.gif" />
                </div>

                <asp:LinkButton ID="lnkSEARCH" runat="server"></asp:LinkButton>
                <asp:HiddenField ID="hidSEARCH" runat="server" />
                <asp:HiddenField ID="hidDOC_ID" runat="server" />
            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>
