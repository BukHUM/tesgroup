<%@ Page Language="VB" AutoEventWireup="false" CodeFile="EMP_RATE.aspx.vb" Inherits="REPORTS_EMP_RATE_EMP_RATE" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>TES.REPORT</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        @media screen {
            body{
                background-color:#f5f5f5;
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
            #gv1{ 
                font-size:9pt; 
            }
        }
        @media print {
            body{
                background-color:white;
            }
            .body{
                box-shadow:none;
            }
            #gv1{
                font-size:6pt;
            }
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

        table               { width:100%; }
        
        header              { padding-top: 1px; }
        header h1           { font-size: 1.3em; }
        header h3           { font-size: 1.0em; }
        h1,h3               { padding:5px 0px; margin:0; } 
        footer              { padding-top:50px; }
        footer td           { text-align: center; }

        
        #gv1 th,td          { padding:3px 10px; }
        #gv1 th             { text-align:center; }
        #gv1 td             { cursor:pointer; }
        #gv1 tr:hover td    { background-color:#e9e9e9; }
    </style>
</head>
<body>
    <form id="form1" runat="server">
        <asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>
        <asp:UpdatePanel ID="UpdatePanel1" runat="server">
            <ContentTemplate>
                <div class="body">
                    <header>
                        <!-- <img src="../../../imgs/thaien.jpg" width="800" alt=""> -->
                        <h1>THAI ENVIRONMENT SYSTEMS LTD., PART.</h1>
                        <h3 style="border-bottom: double 3px gray;">
                            <div style="font-size:9pt;">112/45 Moo 6, Bangchak, Phrapradaeng, SamutPrakan 10130 Thailand</div>
                            <!-- <div class="font-2">สำนักงานใหญ่ ไทยเอ็นไวรอนเม็นท์ซีสเท็มส์</div> -->
                            <!-- <div class="font-1">112/45 หมู่ 6 ตำบลบางจาก อำเภอพระประแดง จังหวัดสมุทรปราการ 10130 ประเทศไทย</div>                 -->
                            <div style="font-size:9pt;">TEL : (02)817-5950-3&nbsp;&nbsp;&nbsp;FAX : (02)817-7183&nbsp;&nbsp;&nbsp;E-MAIL : eqm@thaien.co.th</div>
                            <h2 class="text-center">รายงานผลตอบแทนการเก็บขนมูลฝอย</h2>
                            <asp:Panel ID="pnTxtWhere" runat="server"><asp:Label ID="lblWHERE" runat="server" Text=""></asp:Label></asp:Panel>
                        </h3>
                    </header>

                    <div id="dvGV1">
                        <asp:GridView ID="gv11" runat="server"></asp:GridView>
                        <asp:GridView ID="gv1" runat="server" AutoGenerateColumns="false">
                            <Columns>
                                <asp:BoundField DataField="NO" HeaderText="ลำดับ" ItemStyle-CssClass="text-center" ItemStyle-Width="0"/>
                                <asp:BoundField DataField="emp_id" HeaderText="ไอดี พนง"  ItemStyle-CssClass="text-center HIDE" HeaderStyle-CssClass="HIDE" />
                                <asp:BoundField DataField="emp_name" HeaderText="ชื่อพนักงาน" ItemStyle-CssClass="text-left" />
                                <asp:BoundField DataField="department" HeaderText="ตำแหน่ง" ItemStyle-CssClass="text-left" />

<%--                                <asp:BoundField DataField="total_day" HeaderText="จำนวนวัน\nเก็บขน"  ItemStyle-CssClass="text-right" ItemStyle-Width="0" DataFormatString="{0:N0}"/>
                                <asp:BoundField DataField="man_day" HeaderText="จำนวนวัน\nมาเก็บขน" ItemStyle-CssClass="text-right" ItemStyle-Width="0" DataFormatString="{0:N0}"/>
                                <asp:BoundField DataField="total_order" HeaderText="จำนวน รพ.\nต้องเก็บขน"  ItemStyle-CssClass="text-right" ItemStyle-Width="0" DataFormatString="{0:N0}"/>
                                <asp:BoundField DataField="man_order" HeaderText="จำนวน รพ.\nมาเก็บขน" ItemStyle-CssClass="text-right" ItemStyle-Width="0" DataFormatString="{0:N0}"/>--%>

                                <asp:BoundField DataField="ZONE_ID" HeaderText="สาย"  ItemStyle-CssClass="text-center" ItemStyle-Width="0" DataFormatString=""/>
                                
                                <asp:BoundField DataField="WASTE_WEIGHT" HeaderText="นน.ขยะ\nทั้งหมด"  ItemStyle-CssClass="text-right" ItemStyle-Width="0" DataFormatString="{0:N2}"/>
                                <asp:BoundField DataField="TON400" HeaderText="นน.ขยะ\n400/ตัน"  ItemStyle-CssClass="text-right" ItemStyle-Width="0" DataFormatString="{0:N2}"/>
                                <asp:BoundField DataField="TON350" HeaderText="นน.ขยะ\n350/ตัน" ItemStyle-CssClass="text-right" ItemStyle-Width="0" DataFormatString="{0:N2}"/>
                                <asp:BoundField DataField="TON575" HeaderText="นน.ขยะ\n575/ตัน"  ItemStyle-CssClass="text-right" ItemStyle-Width="0" DataFormatString="{0:N2}"/>
                                <asp:BoundField DataField="TON525" HeaderText="นน.ขยะ\n525/ตัน" ItemStyle-CssClass="text-right" ItemStyle-Width="0" DataFormatString="{0:N2}"/>
                                <asp:BoundField DataField="TON750" HeaderText="นน.ขยะ\n750/ตัน"  ItemStyle-CssClass="text-right" ItemStyle-Width="0" DataFormatString="{0:N2}"/>
                                <asp:BoundField DataField="TOTAL_TON" HeaderText="รวมจำนวน\nนน.ขยะ" ItemStyle-CssClass="text-right" ItemStyle-Width="0" DataFormatString="{0:N2}"/>
                                <asp:BoundField DataField="TOTAL_AMNT" HeaderText="รวมจำนวน\nเป็นเงิน"  ItemStyle-CssClass="text-right" ItemStyle-Width="0" DataFormatString="{0:N2}"/>

                            </Columns>
                        </asp:GridView>
                    </div>


                    <footer>
                        <table>
                            <tbody><tr>
                                <td>...........................................................................</td>
                                <td>...........................................................................</td>
                            </tr>
                            <tr>
                                <td>ผู้จัดทำ</td>
                                <td>ผู้ตรวจสอบ</td>
                            </tr>
                        </tbody></table>
                    </footer>
                

                    <script>
                        function openSubReport(v) {
                            //window.open('SUB/' + v);
                            window.open('' + v);
                        }
                    </script>
                </div>
            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>

