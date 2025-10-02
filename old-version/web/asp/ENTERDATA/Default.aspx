<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default.aspx.vb" Inherits="ENTERDATA_Default" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>TES.ENTER DATA MANUAL</title>
    <style>
        #dv-body {
            width:1000px;
            margin:0 auto;
            background-color:#f8f8f8;
        }
        .dv-select {
            padding:15px;
            padding-bottom:0px;
        }
        #dv-gv1 {
            padding:15px;
        }
        #gv1 {
            background-color:white;
            font-size:9pt;
            width:100%;
        }
        .HIDE {
            display:none;
        }
        .left {
            text-align:left;
        }
        .right {
            text-align:right;
        }
        .center {
            text-align:center;
        }
        .col-hos {
            min-width:350px;
        }
        .col-no {
            width:30px;
        }
        .col-chk {
            width: 20px;
        }
        .chk {
            zoom: 1.2;
        }
        #pnDOC,#pnSAVE {
            display:inline-block;
            margin-left:30px;
        }
    </style>

</head>
<body>
    <form id="form1" runat="server">
        <asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>
        <asp:UpdatePanel ID="UpdatePanel1" runat="server">
            <ContentTemplate>
                <div class="center">
                    <img src="../imgs/HEAD_TES01.jpg" />
                </div>
                <h1 class="center">
                    บันทึกรายการฉุกเฉิน นน.เก็บขน
                </h1>
                <div id="dv-body">
                    <div class="dv-select">
                        <asp:DropDownList ID="cboCREATE" runat="server" AutoPostBack="True"></asp:DropDownList>
                        <asp:DropDownList ID="cboHOS" runat="server" AutoPostBack="True"></asp:DropDownList>
                        <asp:Panel ID="pnDOC" runat="server">
                            เลขที่บันทึก <asp:DropDownList ID="cboDOC" runat="server" AutoPostBack="True"></asp:DropDownList>
                        </asp:Panel>
                        <asp:Panel ID="pnSAVE" runat="server">
                            <input id="btnSAVE" type="button" value="บันทึกข้อมูล" 
                                onclick="document.getElementById('btnSAVE').className = 'HIDE'; document.getElementById('btnCANCELSAVE').className = ''; document.getElementById('btnCONFSAVE').className = '';" 
                            />
                            <input id="btnCANCELSAVE" type="button" value="ยกเลิก-บันทึกข้อมูล" style="color:red;" class="HIDE" 
                                onclick="document.getElementById('btnSAVE').className = '';
    document.getElementById('btnCANCELSAVE').className = 'HIDE';
    document.getElementById('btnCONFSAVE').className = 'HIDE';" 
                            />
                            <input id="btnCONFSAVE" type="button" value="ยันยัน-บันทึกข้อมูล" style="color:blue;" class="HIDE" 
                                onclick="document.getElementById('btnSAVE').className = 'HIDE';
    document.getElementById('btnCANCELSAVE').className = 'HIDE';
    document.getElementById('btnCONFSAVE').className = 'HIDE';
    document.getElementById('dv-gv1').className = 'HIDE';
    document.getElementById('dv-body').className = 'HIDE';
    document.getElementById('dv-load').className = '';
    document.getElementById('lnkSAVE').click();"
                            />
                            <asp:LinkButton ID="lnkSAVE" runat="server"></asp:LinkButton>
                        </asp:Panel>
                    </div>
                    <div id="dv-gv1">
                        <asp:GridView ID="gv1" runat="server" AutoGenerateColumns="False">
                            <Columns>
                                <asp:BoundField DataField="ID" > <%--0--%>
                                <HeaderStyle CssClass="HIDE" />
                                <ItemStyle CssClass="HIDE" />
                                </asp:BoundField>
                                <asp:BoundField DataField="BATCH" > <%--1--%>
                                <HeaderStyle CssClass="HIDE" />
                                <ItemStyle CssClass="HIDE" />
                                </asp:BoundField>
                                <asp:BoundField DataField="SEQ" > <%--2--%>
                                <HeaderStyle CssClass="HIDE" />
                                <ItemStyle CssClass="HIDE" />
                                </asp:BoundField>
                                <asp:BoundField DataField="DT_GROUP" > <%--3--%>
                                <HeaderStyle CssClass="HIDE" />
                                <ItemStyle CssClass="HIDE" />
                                </asp:BoundField>
                                <asp:BoundField DataField="GROUP_ID" HeaderText="GROUP_ID" > <%--4--%>
                                <HeaderStyle CssClass="HIDE" />
                                <ItemStyle CssClass="HIDE" />
                                </asp:BoundField>
                                <asp:BoundField DataField="QRID" HeaderText="QRID" > <%--5--%>
                                <HeaderStyle CssClass="HIDE" />
                                <ItemStyle CssClass="HIDE" />
                                </asp:BoundField>
                                <asp:BoundField DataField="NO" HeaderText="#" > <%--6--%>
                                <HeaderStyle CssClass="center" />
                                <ItemStyle CssClass="center col-no" />
                                </asp:BoundField>
                                <asp:BoundField DataField="GROUP_NAME" HeaderText="โรงพยาบาล" > <%--7--%>
                                <HeaderStyle CssClass="left" />
                                <ItemStyle CssClass="left col-hos" />
                                </asp:BoundField>
                                <asp:BoundField DataField="QRCODE" HeaderText="คิวอาร์โค้ด" > <%--8--%>
                                <HeaderStyle CssClass="center" />
                                <ItemStyle CssClass="center" />
                                </asp:BoundField>
                                <asp:BoundField DataField="TANK_WEIGHT" HeaderText="นน.ถัง" > <%--9--%>
                                <HeaderStyle CssClass="right" />
                                <ItemStyle CssClass="right" />
                                </asp:BoundField>
                                <asp:BoundField DataField="WASTE_WEIGHT" HeaderText="นน.ขยะ" > <%--10--%>
                                <HeaderStyle CssClass="right" />
                                <ItemStyle CssClass="right" />
                                </asp:BoundField>
                                <asp:BoundField DataField="TANK_WASTE_WEIGHT" HeaderText="นน.ถัง+ขยะ" > <%--11--%>
                                <HeaderStyle CssClass="right" />
                                <ItemStyle CssClass="right" />
                                </asp:BoundField>
                                <asp:BoundField DataField="UPDATED_DATE" HeaderText="วันที่อัพเดทขึ้นระบบ" > <%--12--%>
                                <HeaderStyle CssClass="center" />
                                <ItemStyle CssClass="center" />
                                </asp:BoundField>
                                <asp:TemplateField HeaderText="" ItemStyle-CssClass="col-chk"> <%--12--%>
                                    <ItemTemplate>
                                        <asp:CheckBox ID="chk" Checked="true" Enabled="false" CssClass="chk" runat="server" />
                                    </ItemTemplate>
                                </asp:TemplateField>
                            </Columns>
                        </asp:GridView>
                    </div>
                </div>

                <div id="dv-load" class="HIDE">
                    <div class="center">
                        <img src="../imgs/loading1.gif"  />
                    </div>
                </div>

            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>
