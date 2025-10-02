<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default.aspx.vb" Inherits="_Default" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>TES.REPORT</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        body,html{
          /*height: 100%;*/
          margin: 0;
          padding-top:0px;
          background:url(imgs/bg1.jpg) no-repeat center center fixed;
          background-size: cover;
          color:white;
          font-family:Tahoma;
          font-size:10pt;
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
        .HIDE{
            display:none;
        }
        span{
            color:white;
        }
        .box-1{
            background-color:rgba(0, 0, 0, 0.65);
            /*width:100%;*/
            width:650px;
            /*min-width:500px;*/
            padding:15px 25px;
            margin:0 auto;
            /*font-size:12pt;*/
            box-shadow:0px 0px 30px #e5e5e5;
        }
        select{
            padding:5px;
            width: 100%;
        }
        .txt{
            display:inline-block;
            width: 135px;
        }
        input{
            padding: 5px;
        }
        #lnkLOAD{
            border:solid 1px;
            padding: 5px 15px;
            text-decoration:none;
            background-color:white;
        }
        #lnkCLEAR{
            border:solid 1px;
            padding: 5px 15px;
            text-decoration:none;
            color:red;
            background-color:white;
        }
        .spn-close{
            color:red;
            text-decoration:underline;
            cursor:pointer;
            text-shadow:0px 0px 25px black;
        }
        table{
            border:none;
        }
        td{
            border:none;
            border-bottom:solid 1px #f8f8f8;
            font-size:8pt;
            padding:5px 0px;
            padding-left:5px;
        }
        tr:hover td{
            background-color:#dcf0ff;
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
        .dv-table{
            color:black;
            box-shadow:0px 0px 5px #dedede;
            background:rgba(255, 255, 255, 0.9);
            display:inline-block; 
            margin-left:10px;
            width:calc(100% - 220px);
            height:100px; 
            overflow:auto; 
            border:solid 1px #eaeaea;
        }
    </style>
    <script>
        function LOADING() {
            document.getElementById("dvLOAD").className = "";
        }
        function showGV(gvNAME) {
            if (gvNAME != 'dvGVDOCNO') { document.getElementById('dvGVDOCNO').className = "HIDE"; }
            if (gvNAME != 'dvGVHOS') { document.getElementById('dvGVHOS').className = "HIDE"; }
            if (gvNAME != 'dvGVZONE') { document.getElementById('dvGVZONE').className = "HIDE"; }
            if (gvNAME != 'dvGVFAC') { document.getElementById('dvGVFAC').className = "HIDE"; }
            if (gvNAME != 'dvGVDRIVER') { document.getElementById('dvGVDRIVER').className = "HIDE"; }
            if (gvNAME != 'dvGVWORKER') { document.getElementById('dvGVWORKER').className = "HIDE"; }
            if (gvNAME != 'dvGVCAR') { document.getElementById('dvGVCAR').className = "HIDE"; }
            if (gvNAME != 'dvGVWASTE') { document.getElementById('dvGVWASTE').className = "HIDE"; }

            document.getElementById(gvNAME).className = "";
            CHKENABLE_SET_BTNDISABLE();
        }
        function hideGV(gvNAME) {
            document.getElementById(gvNAME).className = "HIDE";
            CHKENABLE_SET_BTNDISABLE();
        }
        function gvClick(row) {
            document.getElementById('hidROW').value = row;
            document.getElementById('lnkGV_CLICK').click();
        }
        function CHKENABLE_SET_BTNDISABLE() {
            var txtDOC_NO = document.getElementById('txtDOC_NO');
            var txtZONE = document.getElementById('txtZONE');
            var txtHOS = document.getElementById('txtHOS');
            var txtFAC = document.getElementById('txtFAC');
            var txtDRIVER = document.getElementById('txtDRIVER');
            var txtWORKER = document.getElementById('txtWORKER');
            var txtCAR = document.getElementById('txtCAR');
            var txtWASTE = document.getElementById('txtWASTE');

            if (txtDOC_NO.disabled == true) { document.getElementById('btnDOC').disabled = "disabled"; } else { document.getElementById('btnDOC').disabled = ""; };
            if (txtZONE.disabled == true) { document.getElementById('btnZONE').disabled = "disabled"; } else { document.getElementById('btnZONE').disabled = ""; };
            if (txtHOS.disabled == true) { document.getElementById('btnHOS').disabled = "disabled"; } else { document.getElementById('btnHOS').disabled = ""; };
            if (txtFAC.disabled == true) { document.getElementById('btnFAC').disabled = "disabled"; } else { document.getElementById('btnFAC').disabled = ""; };
            if (txtDRIVER.disabled == true) { document.getElementById('btnDRIVER').disabled = "disabled"; } else { document.getElementById('btnDRIVER').disabled = ""; };
            if (txtWORKER.disabled == true) { document.getElementById('btnWORKER').disabled = "disabled"; } else { document.getElementById('btnWORKER').disabled = ""; };
            if (txtCAR.disabled == true) { document.getElementById('btnCAR').disabled = "disabled"; } else { document.getElementById('btnCAR').disabled = ""; };
            if (txtWASTE.disabled == true) { document.getElementById('btnWASTE').disabled = "disabled"; } else { document.getElementById('btnWASTE').disabled = ""; };
        }
    </script>
</head>
<body onload="CHKENABLE_SET_BTNDISABLE();">
    <form id="form1" runat="server">
        <asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>
        <asp:UpdatePanel ID="UpdatePanel1" runat="server">
            <ContentTemplate>
                <h1 class="text-center">THAI ENVIRONMENT SYSTEM REPORT</h1>
                <h4 class="text-center">เลือกรายงานการสแดงผล</h4>
                <div class="box-1 text-center" style="">
                    <h3 style="color:white">รายงาน</h3>
                    <hr />
                    <asp:DropDownList ID="cboREPORT" AutoPostBack="true" runat="server"></asp:DropDownList> 
                    <hr />
                    <br />

                    <asp:Panel ID="pnDATE" runat="server" style="">
                        <span class="txt text-center">ระหว่างวันที่</span> <asp:TextBox ID="txtFDATE" Width="130" TextMode="Date" runat="server" AutoPostBack="true" ></asp:TextBox>
                        <span class="txt">ถึงวันที่</span> <asp:TextBox ID="txtTDATE"  Width="130" TextMode="Date" runat="server" AutoPostBack="true"></asp:TextBox>
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    </asp:Panel>
                   

                    <asp:Panel ID="pnZONE" runat="server">
                        <span class="txt">สาย</span> <asp:TextBox ID="txtZONE" AutoPostBack="true" AutoComplete="off"  Width="65%" runat="server"></asp:TextBox>
                        <input type="button" value="ค้นหา" onclick="showGV('dvGVZONE')" id="btnZONE" disabled = "disabled"/>
                        <div id="dvGVZONE" style="text-align:left;padding-left:5px;" class="HIDE">
                            <span class="txt"></span>
                            <div class="text-left dv-table" >
                                <asp:GridView ID="gvZONE" runat="server" AutoGenerateColumns="False" style="width:calc(100% - 0px);" ShowHeader="False">
                                    <Columns>
                                        <asp:BoundField DataField="ID" HeaderText="ID">
                                        <HeaderStyle CssClass="HIDE" />
                                        <ItemStyle CssClass="HIDE" />
                                        </asp:BoundField>
                                        <asp:BoundField DataField="NAME" HeaderText="NAME"/>
                                    </Columns>
                                </asp:GridView>
                            </div>
                            <div class="text-right" style="padding-right:70px;"><span class="spn-close" onclick="hideGV('dvGVZONE')">X-close</span></div>
                        </div>
                    </asp:Panel>

                    <asp:Panel ID="pnHOS" runat="server">
                        <span class="txt">โรงพยาบาล</span> <asp:TextBox ID="txtHOS" AutoPostBack="true" AutoComplete="off"  Width="65%" runat="server"></asp:TextBox>
                        <input type="button" value="ค้นหา" onclick="showGV('dvGVHOS')" id="btnHOS" disabled = "disabled"/>
                        <div id="dvGVHOS" style="text-align:left;padding-left:5px;" class="HIDE">
                            <span class="txt"></span>
                            <div class="text-left dv-table" >
                                <asp:GridView ID="gvHOS" runat="server" AutoGenerateColumns="False" style="width:calc(100% - 0px);" ShowHeader="False">
                                    <Columns>
                                        <asp:BoundField DataField="ID" HeaderText="ID">
                                        <HeaderStyle CssClass="HIDE" />
                                        <ItemStyle CssClass="HIDE" />
                                        </asp:BoundField>
                                        <asp:BoundField DataField="NAME" HeaderText="NAME"/>
                                    </Columns>
                                </asp:GridView>
                            </div>
                            <div class="text-right" style="padding-right:70px;"><span class="spn-close" onclick="hideGV('dvGVHOS')">X-close</span></div>
                        </div>
                    </asp:Panel>

                    <asp:Panel ID="pnFAC" runat="server">
                        <span class="txt">ศูนย์กำจัด</span> <asp:TextBox ID="txtFAC" AutoPostBack="true" AutoComplete="off"  Width="65%" runat="server"></asp:TextBox>
                        <input type="button" value="ค้นหา" onclick="showGV('dvGVFAC')" id="btnFAC" disabled = "disabled"/>
                        <div id="dvGVFAC" style="text-align:left;padding-left:5px;" class="HIDE">
                            <span class="txt"></span>
                            <div class="text-left dv-table" >
                                <asp:GridView ID="gvFAC" runat="server" AutoGenerateColumns="False" style="width:calc(100% - 0px);" ShowHeader="False">
                                    <Columns>
                                        <asp:BoundField DataField="ID" HeaderText="ID">
                                        <HeaderStyle CssClass="HIDE" />
                                        <ItemStyle CssClass="HIDE" />
                                        </asp:BoundField>
                                        <asp:BoundField DataField="NAME" HeaderText="NAME"/>
                                    </Columns>
                                </asp:GridView>
                            </div>
                            <div class="text-right" style="padding-right:70px;"><span class="spn-close" onclick="hideGV('dvGVFAC')">X-close</span></div>
                        </div>
                    </asp:Panel>

                    <asp:Panel ID="pnDRIVER" runat="server">
                        <span class="txt">พนักงานขับรถ</span> <asp:TextBox ID="txtDRIVER" AutoPostBack="true" AutoComplete="off"  Width="65%" runat="server"></asp:TextBox>
                        <input type="button" value="ค้นหา" onclick="showGV('dvGVDRIVER')" id="btnDRIVER" disabled = "disabled"/>
                        <div id="dvGVDRIVER" style="text-align:left;padding-left:5px;" class="HIDE">
                            <span class="txt"></span>
                            <div class="text-left dv-table" >
                                <asp:GridView ID="gvDRIVER" runat="server" AutoGenerateColumns="False" style="width:calc(100% - 0px);" ShowHeader="False">
                                    <Columns>
                                        <asp:BoundField DataField="ID" HeaderText="ID">
                                        <HeaderStyle CssClass="HIDE" />
                                        <ItemStyle CssClass="HIDE" />
                                        </asp:BoundField>
                                        <asp:BoundField DataField="NAME" HeaderText="NAME"/>
                                    </Columns>
                                </asp:GridView>
                            </div>
                            <div class="text-right" style="padding-right:70px;"><span class="spn-close" onclick="hideGV('dvGVDRIVER')">X-close</span></div>
                        </div>
                    </asp:Panel>

                    <asp:Panel ID="pnWORKER" runat="server">
                        <span class="txt">พนักงานเก็บขน</span> <asp:TextBox ID="txtWORKER" AutoPostBack="true" AutoComplete="off"  Width="65%" runat="server"></asp:TextBox>
                        <input type="button" value="ค้นหา" onclick="showGV('dvGVWORKER')" id="btnWORKER" disabled = "disabled"/>
                        <div id="dvGVWORKER" style="text-align:left;padding-left:5px;" class="HIDE">
                            <span class="txt"></span>
                            <div class="text-left dv-table" >
                                <asp:GridView ID="gvWORKER" runat="server" AutoGenerateColumns="False" style="width:calc(100% - 0px);" ShowHeader="False">
                                    <Columns>
                                        <asp:BoundField DataField="ID" HeaderText="ID">
                                        <HeaderStyle CssClass="HIDE" />
                                        <ItemStyle CssClass="HIDE" />
                                        </asp:BoundField>
                                        <asp:BoundField DataField="NAME" HeaderText="NAME"/>
                                    </Columns>
                                </asp:GridView>
                            </div>
                            <div class="text-right" style="padding-right:70px;"><span class="spn-close" onclick="hideGV('dvGVWORKER')">X-close</span></div>
                        </div>
                    </asp:Panel>

                    <asp:Panel ID="pnCAR" runat="server">
                        <span class="txt">ทะเบียนรถ</span> <asp:TextBox ID="txtCAR" AutoPostBack="true" AutoComplete="off"  Width="65%" runat="server"></asp:TextBox>
                        <input type="button" value="ค้นหา" onclick="showGV('dvGVCAR')" id="btnCAR" disabled = "disabled"/>
                        <div id="dvGVCAR" style="text-align:left;padding-left:5px;" class="HIDE">
                            <span class="txt"></span>
                            <div class="text-left dv-table" >
                                <asp:GridView ID="gvCAR" runat="server" AutoGenerateColumns="False" style="width:calc(100% - 0px);" ShowHeader="False">
                                    <Columns>
                                        <asp:BoundField DataField="ID" HeaderText="ID">
                                        <HeaderStyle CssClass="HIDE" />
                                        <ItemStyle CssClass="HIDE" />
                                        </asp:BoundField>
                                        <asp:BoundField DataField="NAME" HeaderText="NAME"/>
                                    </Columns>
                                </asp:GridView>
                            </div>
                            <div class="text-right" style="padding-right:70px;"><span class="spn-close" onclick="hideGV('dvGVCAR')">X-close</span></div>
                        </div>
                    </asp:Panel>

                    <asp:Panel ID="pnWASTE" runat="server">
                        <span class="txt">ประเภทมูลฝอย</span> <asp:TextBox ID="txtWASTE" AutoPostBack="true" AutoComplete="off"  Width="65%" runat="server"></asp:TextBox>
                        <input type="button" value="ค้นหา" onclick="showGV('dvGVWASTE')" id="btnWASTE" disabled = "disabled"/>
                        <div id="dvGVWASTE" style="text-align:left;padding-left:5px;" class="HIDE">
                            <span class="txt"></span>
                            <div class="text-left dv-table" >
                                <asp:GridView ID="gvWASTE" runat="server" AutoGenerateColumns="False" style="width:calc(100% - 0px);" ShowHeader="False">
                                    <Columns>
                                        <asp:BoundField DataField="ID" HeaderText="ID">
                                        <HeaderStyle CssClass="HIDE" />
                                        <ItemStyle CssClass="HIDE" />
                                        </asp:BoundField>
                                        <asp:BoundField DataField="NAME" HeaderText="NAME"/>
                                    </Columns>
                                </asp:GridView>
                            </div>
                            <div class="text-right" style="padding-right:70px;"><span class="spn-close" onclick="hideGV('dvGVWASTE')">X-close</span></div>
                        </div>
                    </asp:Panel>

                    <asp:Panel ID="pnDOC" runat="server">
                        <span class="txt">เลขที่บันทึก</span> <asp:TextBox ID="txtDOC_NO" AutoPostBack="true" AutoComplete="off"  Width="65%" runat="server"></asp:TextBox>
                        <input type="button" value="ค้นหา" onclick="showGV('dvGVDOCNO')" id="btnDOC" disabled = "disabled"/>
                        <div id="dvGVDOCNO" style="text-align:left;padding-left:5px;" class="HIDE">
                            <span class="txt"></span>
                            <div class="text-left dv-table">
                                <asp:GridView ID="gvDOCNO" runat="server" AutoGenerateColumns="False" style="width:calc(100% - 0px);" ShowHeader="False">
                                    <Columns>
                                        <asp:BoundField DataField="ID" HeaderText="ID">
                                        <HeaderStyle CssClass="HIDE" />
                                        <ItemStyle CssClass="HIDE" />
                                        </asp:BoundField>
                                        <asp:BoundField DataField="NAME" HeaderText="NAME"/>
                                    </Columns>
                                </asp:GridView>
                            </div>
                            <div class="text-right" style="padding-right:70px;"><span class="spn-close" onclick="hideGV('dvGVDOCNO')">X-close</span></div>
                        </div>
                    </asp:Panel>

                    <asp:Panel ID="pnDOCA5" Visible="true" runat="server">
                        <span class="txt">เอกสาร ตช.</span> <asp:DropDownList ID="cboDOCA5" Width="67%" runat="server">
                            <asp:ListItem></asp:ListItem>
                            <asp:ListItem Value="DOC011">ตช.01/1</asp:ListItem>
                            <asp:ListItem Value="DOC012">ตช.01/2</asp:ListItem>
                            <asp:ListItem Value="DOC02">ตช.02</asp:ListItem>
                            <asp:ListItem Value="DOC03">ตช.03</asp:ListItem>
                            <asp:ListItem Value="DOC04">ตช.04</asp:ListItem>
                            <asp:ListItem Value="DOC05">ตช.05</asp:ListItem>
                        </asp:DropDownList>
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    </asp:Panel>

                    <div class="text-right">
                        <br />
                        <br />
                        <hr />
                        <br />
                        <asp:LinkButton ID="lnkLOAD" runat="server">เรียกรายงาน</asp:LinkButton>&nbsp;&nbsp;&nbsp;
                        <asp:LinkButton ID="lnkCLEAR" runat="server">เคลียร์ค่า</asp:LinkButton>
                        <br />
                        <br />
                    </div>
                </div>





                <div id="dvLOAD" class="HIDE">
                    <img src="../../imgs/Loading.gif" />
                </div> 
                <asp:HiddenField ID="hidROW" runat="server" />
                <asp:LinkButton ID="lnkGV_CLICK" runat="server"></asp:LinkButton>
                <a id="aOPEN" href="#" target="_blank"></a>
                <script></script>




            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>
