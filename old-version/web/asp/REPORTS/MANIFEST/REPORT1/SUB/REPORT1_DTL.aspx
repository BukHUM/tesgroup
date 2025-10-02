<%@ Page Language="VB" AutoEventWireup="false" CodeFile="REPORT1_DTL.aspx.vb" Inherits="REPORTS_MANIFEST_REPORT1_SUB_REPORT1_DTL" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>TES.REPORT</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        body{
            background-color:#f5f5f5;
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
        .body{
            width:80%;
            min-height:29.5cm;
            min-width:21cm;
            max-width:1200px;
            margin:0 auto;
            background:white;
            padding:15px;
            box-shadow:0px 0px 15px #e9e9e9;
        }
        #dvGV1{
        }
        #gv1 td{
            border:solid 1px #e9e9e9;
            padding:2px 8px;
            
        }
        #gv1 th{
            background-color:#e9e9e9;
            border:solid 1px #dcdcdc;
            padding:3px 8px;
        }
        #gv1 {
            font-size:10pt;
            margin:0 auto;
        }
        .no-boder{
            padding-top:5px;
            border:solid 1px white;
        }
        .total{
            font-size:12pt; font-weight:bold;
        }
        .row-act{
            cursor:pointer;
        }
        .row-act:hover {
            background:#f3f3f3;
            cursor:pointer;
        }
    </style>
</head>
<body>
    <form id="form1" runat="server">
        <asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>
        <asp:UpdatePanel ID="UpdatePanel1" runat="server">
            <ContentTemplate>
                <div class="body">
                    <div class="text-center">
                        <h1>รายงานสรุปรวมน้ำหนักมูลฝอย</h1>
                        <h4><asp:Label ID="lblWHERE" runat="server" Text=""></asp:Label></h4>
                    </div>
                    <div id="dvLOAD" class="HIDE">
                        <div class="text-center">
                            <img src="../../../imgs/Loading.gif" height="50"  />
                        </div>
                    </div>
                    <div id="dvGV1">
                        <asp:GridView ID="gv1" runat="server" AutoGenerateColumns="False">
                            <Columns>
                                <asp:BoundField DataField="NO" HeaderText="ลำดับ" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-center" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-center" />
                                </asp:BoundField>
                                <asp:BoundField DataField="DOC_DATE1" HeaderText="วันที่" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-center" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-center" />
                                </asp:BoundField>
                                <asp:BoundField DataField="DOC_NO" HeaderText="เลขที่บันทึก" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-center" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-center" />
                                </asp:BoundField>
                                <asp:BoundField DataField="REF_NO" HeaderText="เอกสารอ้างอิง" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-left" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-left" />
                                </asp:BoundField>
                                <asp:BoundField DataField="TANK_WEIGHT" HeaderText="นน.ถัง" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-right" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-right" />
                                </asp:BoundField>
                                <asp:BoundField DataField="WASTE_WEIGHT" HeaderText="นน.มูลฝอย" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-right" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-right" />
                                </asp:BoundField>
                                <asp:BoundField DataField="TANK_WASTE_WEIGHT" HeaderText="นน.ถัง+มูลฝอย" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-right" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-right" />
                                </asp:BoundField>

                                <asp:BoundField DataField="DRIVER_NAME" HeaderText="พนง.ขับรถ" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-left" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-left" />
                                </asp:BoundField>
 <%--                               <asp:BoundField DataField="WORKER1_NAME" HeaderText="พนง.เก็บขน1" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-left" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-left" />
                                </asp:BoundField>
                                <asp:BoundField DataField="WORKER2_NAME" HeaderText="พนง.เก็บขน2" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-left" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-left" />
                                </asp:BoundField>
                                <asp:BoundField DataField="WORKER3_NAME" HeaderText="พนง.เก็บขน3" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-left" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-left" />
                                </asp:BoundField>
                                <asp:BoundField DataField="WORKER4_NAME" HeaderText="พนง.เก็บขน4" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-left" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-left" />
                                </asp:BoundField>
                                <asp:BoundField DataField="WORKER5_NAME" HeaderText="พนง.เก็บขน5" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-left" >
                                <HeaderStyle CssClass="text-center" />
                                <ItemStyle CssClass="text-left" />
                                </asp:BoundField>--%>
                            </Columns>
                        </asp:GridView>
                    </div>
                </div>

                <script>
                    function openSubReport(i) {
                        window.open('/eqmPDF/REPORTS/DOCA5/?doc=' + i);
                    }
                </script>

            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>

