<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default.aspx.vb" Inherits="EDIT_ZONE_Default" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>TES. Edit-ZONE</title>
    <style>
        body{
            background-color:#f8f8f8;
            font-size:10pt;
        }
        .padd-1{
            padding:15px;
        }
        .txt{
            display:inline-block;width:150px;
        }
        .box-body{
            width: 640px;
            margin:auto;
        }
        .text-center{
            text-align:center;
        }
        .text-left{
            text-align:left;
        }
        .text-right{
            text-align:right;
        }
        input[type=text] {
            padding:5px;
        }
        #gvHOS {
            border:none;
            width:100%;
        }
        #gvHOS th,#gvHOS td{
            border:none;
            border-bottom:solid 1px #f8f8f8;
        }
        #gvHOS tr:hover td{
            background-color:#e3f3ff;
            cursor:pointer;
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
        .HIDE{
            display:none;
        }
        #lnkSAVE{
            margin-top:15px;
            display:inline-block;
            padding:10px 30px;
            border:solid 1px #0026ff;
            text-decoration:none;
        }
        #lnkCANCEL{
            margin-top:15px;
            display:inline-block;
            padding:10px 5px;
            border:solid 1px red;
            text-decoration:none;
        }
        #gvQR{
            font-size:9pt;
        }
    </style>
    <script>
        function LOADING() {
            document.getElementById("dvLOAD").className = "";
        }
    </script>
</head>
<body>
    <form id="form1" runat="server">
        <asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>
        <asp:UpdatePanel ID="UpdatePanel1" runat="server">
            <ContentTemplate>
                <div style="text-align:center">
                    <img id="imgLOGO" src="../../imgs/HEAD_TES01.jpg" />
                    <h1 >Thai Environment System Group</h1>
                    <h2 >UPDATE TANK</h2>
                </div>
                <div class="box-body HIDE1">
                    <div class="padd-1">
                        <div>
                            <%--<h1 class="text-center">แก้ไขข้อมูลคิวอาร์โค้ดถังมูลฝอย</h1>--%>
                            <asp:DropDownList ID="cboEDIT_TYPE" AutoPostBack="true" runat="server" style="width:88%;padding:5px;">
                                <asp:ListItem>คำร้องขอเปลี่ยนข้อมูล</asp:ListItem>
<%--                                <asp:ListItem>ผู้ครอบครอง/เจ้าของถัง</asp:ListItem>
                                <asp:ListItem>สาย</asp:ListItem>
                                <asp:ListItem>จัดเก็บอยู่ที่-โรงพยาบาล</asp:ListItem>
                                <asp:ListItem>จัดเก็บอยู่ที่-โรงงานกำจัด</asp:ListItem>
                                <asp:ListItem>จัดเก็บอยู่ที่-รถเก็บขน</asp:ListItem>--%>
                                <asp:ListItem>บันทึกรายการฉุกเฉิน นน.เก็บขน</asp:ListItem>
                            </asp:DropDownList>
                            &nbsp;&nbsp;
                            <asp:LinkButton ID="lnkEDIT_TYPE" runat="server" Font-Size="14pt">โหลด</asp:LinkButton>
                        </div>
                        <br /><br />

                        <asp:Panel ID="pnDATA" runat="server" CssClass="HIDE">
                            <div style="background:white;padding:15px;padding-bottom:20px;">
                                <asp:Panel ID="pnZONE" runat="server" CssClass="HIDE">
                                    <h2 class="text-center">แก้ไข สาย-ที่ใช้งานถัง</h2>
                                    <asp:DropDownList ID="cboONSITE" style="width:100%;padding:5px;" DataTextField="ZONE_ID" DataValueField="ZONE_ID" runat="server"></asp:DropDownList>
                                </asp:Panel>

                                <asp:Panel ID="pnCAR" runat="server" CssClass="HIDE">
                                    <h2 class="text-center">จัดเก็บอยู่ที่-รถเก็บขน</h2>
                                    <asp:DropDownList ID="cboCAR" style="width:100%;padding:5px;" DataTextField="CAR_NO" DataValueField="ID" runat="server"></asp:DropDownList>
                                </asp:Panel>

                                <asp:Panel ID="pnHOS" runat="server" CssClass="HIDE">
                                    <h2 class="text-center">
                                        <asp:Label ID="lblTitleHOS" runat="server" Text="แก้ไขผู้ครอบครองถัง/เจ้าของถัง"></asp:Label></h2>
                                    <div>
                                        <asp:TextBox ID="txtHOS_SEARCH" AutoComplete="off" style="width:calc(100% - 50px);" runat="server" placeholder="ค้นหา..."></asp:TextBox>
                                        <asp:LinkButton ID="lnkSHOW_gvHOS" runat="server">ค้นหา</asp:LinkButton>
                                    </div>

                                    <asp:Panel ID="pngvHOS" runat="server" CssClass="HIDE">
                                        <div >
                                            <div class="txt" style="width:calc(100% - 50px); height:300px; overflow:auto; border:solid 1px #d0d0d0;box-shadow:0px 0px 15px #dedede;padding:3px;">
                                                <asp:GridView ID="gvHOS" CssClass="" runat="server" style="background:white;" AutoGenerateColumns="False" ShowHeader="False">
                                                    <Columns>
                                                        <asp:BoundField DataField="ID" HeaderText="ID"  HeaderStyle-CssClass="HIDE" ItemStyle-CssClass="HIDE"/>
                                                        <asp:BoundField DataField="HOSPITAL_NAME" HeaderText="NAME" />
                                                    </Columns>
                                                </asp:GridView>
                                                <asp:LinkButton ID="lnkgvHOS_SEARCH" runat="server"></asp:LinkButton>
                                                <script>function gvHOS_click(indx) { document.getElementById('hidROW_gvHOS').value = indx; document.getElementById('lnkgvHOS_SEARCH').click(); }</script>
                                            </div>
                                            <asp:LinkButton ID="lnkHOS_SEARCH" runat="server"></asp:LinkButton>
                                            <script>function lnkHOS_SEARCH_click() { document.getElementById('lnkHOS_SEARCH').click(); }</script>
                                            <div class="text-right" style="width:560px;">
                                                <asp:LinkButton ID="lnkHIDE_gvHOS" ForeColor="Red" Font-Bold="true" runat="server">X-close</asp:LinkButton>
                                            </div>
                                        </div>
                                    </asp:Panel>
                                    <br />
                                </asp:Panel>

                                <div>
                                    <h3 class="text-center">รายการคิวอาร์โค้ดที่ต้องการแก้ไข</h3>
                                    <div style="padding-top:5px;">
                                        <asp:TextBox ID="txtQRCODE_SELECT" runat="server" Rows="10" Font-Size="9" TextMode="MultiLine" Width="99%"  ReadOnly="True"></asp:TextBox>
                                    </div>
                                    <div class="text-center">
                                        <asp:LinkButton ID="lnkSAVE" runat="server">บันทึกข้อมูล</asp:LinkButton>&nbsp;&nbsp;&nbsp;
                                        <asp:LinkButton ID="lnkCANCEL" ForeColor="Red" runat="server">เคลียร์ค่า</asp:LinkButton>
                                    </div>
                                    <h3 class="text-center">
                                        <asp:Label ID="lblRES" ForeColor="Red" runat="server" Text=""></asp:Label>
                                    </h3>
                                </div>
                            </div>



                            <div>
                            <br /><br />
                            <div style="margin-bottom:5px;">
                                <h3 class="text-center">ค้นหารายการคิวอาร์โค้ด</h3>
                                <asp:TextBox ID="txtQRCODE_FROM" BackColor="Yellow" AutoComplete="off" style="width:calc(50% - 20px);" runat="server" placeholder="ค้นหาคิวอาร์โค้ด เช่น 100"></asp:TextBox>
                                -
                                <asp:TextBox ID="txtQRCODE_TO" BackColor="Yellow" AutoComplete="off" style="width:calc(50% - 20px);" runat="server" placeholder="ค้นหาคิวอาร์โค้ด เช่น 150"></asp:TextBox>
                                <asp:LinkButton ID="lnkQRCODE" runat="server"></asp:LinkButton>
                                <script>function txtQRCODE_onchange() { document.getElementById('lnkQRCODE').click(); }</script>
                            </div>
                       

                            <asp:GridView ID="gvQR" runat="server" style="margin:0 auto; width: 100%;" AutoGenerateColumns="False">
                                <Columns>
                                    <asp:BoundField DataField="ID" HeaderText="ID" HeaderStyle-CssClass="HIDE" ItemStyle-CssClass="HIDE" >
                                    <HeaderStyle CssClass="HIDE" />
                                    <ItemStyle CssClass="HIDE" />
                                    </asp:BoundField>
                                    <asp:BoundField DataField="QRCODE" HeaderText="QRCODE" ItemStyle-CssClass="text-center" >
                                    <ItemStyle CssClass="text-center" />
                                    </asp:BoundField>
                                    <asp:BoundField DataField="HOSPITAL_ID" HeaderText="HOSPITAL_ID" HeaderStyle-CssClass="HIDE" ItemStyle-CssClass="HIDE" >
                                    <HeaderStyle CssClass="HIDE" />
                                    <ItemStyle CssClass="HIDE" />
                                    </asp:BoundField>
                                    <asp:BoundField DataField="HOSPITAL_NAME" HeaderText="COMPANY"  />
                                    <asp:BoundField DataField="ONSITE" HeaderText="ZONE" ItemStyle-CssClass="text-center" >
                                    <ItemStyle CssClass="text-center" />
                                    </asp:BoundField>
                                    <asp:TemplateField>
                                        <ItemTemplate>
                                            <asp:CheckBox ID="chk1" style="zoom:1.5" runat="server" AutoPostBack="True" OnCheckedChanged="chk1_CheckedChanged" />
                                        </ItemTemplate>
                                        <ItemStyle Width="10px" />
                                    </asp:TemplateField>
                                </Columns>
                            </asp:GridView>
                            <br />
                            <div class="text-right">
                                <asp:LinkButton ID="lnkSELECT_ALL" runat="server">เลือกทั้งหมด</asp:LinkButton>
                            </div>

                        </div>
                    </asp:Panel>


                </div>
            </div>




                <div id="dvLOAD" class="HIDE">
                    <img src="../../imgs/Loading.gif" />
                </div>
                <asp:HiddenField ID="hidROW_gvHOS" runat="server" />
                <asp:HiddenField ID="hidROW_gvQR" runat="server" />
            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>
