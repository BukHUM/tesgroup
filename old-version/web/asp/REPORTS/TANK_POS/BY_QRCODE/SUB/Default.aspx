<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default.aspx.vb" Inherits="REPORTS_TANK_POS_BY_QRCODE_SUB_Default" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>TES.REPORT</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        @page{
            width:21cm;
            height:29.5cm;
        }


        @media screen{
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
            .col-no             { width:40px; }
            .col-onsite         { width:80px; }
            .col-id             { width:50px; }
            .col-qrcode         { width:120px; }
            .col-number         { width:90px; }
            .col-tankweight     { width:50px; }
            .col-grouptype      { width:120px; }
            .col-name           {  }

            #gv1                { font-size:11pt; }
            #gv1 th,td          { padding:3px 10px; }
        }


        @media print{
            body{
                background-color:white;
            }
            html,body{
                padding:0px;
                margin:0px;
            }
            .body{
                /*font-size:5pt;*/
                min-height:29.5cm;
                width:21cm;
                max-width:1200px;
                margin:0 auto;
                background:white;
                padding:15px;
                box-shadow:none;
            }
            .col-no             { width:20px; }
            .col-onsite         { width:30px; }
            .col-id             { width:40px; }
            .col-qrcode         { width:80px; }
            .col-number         { width:70px; }
            .col-tankweight     { width:40px; }
            .col-grouptype      {  }
            .col-name           {  }

            #gv1                { font-size:5pt; }
            #gv1 th,td          { padding:3px 5px; }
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


        /*#gv1 td             { cursor:pointer; }*/
        /*#gv1 tr:hover td    { background-color:#e9e9e9; }*/
        #pnTxtWhere         { text-align:center;padding-bottom: 15px; }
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
                            <h2 class="text-center">รายงานติดตาม / ตรวจสอบ ถังมูลฝอย (ประวัติความเคลื่อนไหว)</h2>
                            <asp:Panel ID="pnTxtWhere" runat="server"><asp:Label ID="lblWHERE" runat="server" Text=""></asp:Label></asp:Panel>
                        </h3>
                    </header>

                    <div id="dvGV1">
                        <asp:GridView ID="gv1" runat="server" AutoGenerateColumns="false">
                            <Columns>
                                <asp:BoundField DataField="NO" HeaderText="ลำดับ" ItemStyle-CssClass="text-center col-no"/>
                                <asp:BoundField DataField="ONSITE" HeaderText="สาย(ถัง)" ItemStyle-CssClass="text-center col-onsite"/>
                                <asp:BoundField DataField="QR_ID" HeaderText="รหัส" ItemStyle-CssClass="text-center col-id" />
                                <asp:BoundField DataField="QR" HeaderText="คิวอาร์โค้ด" ItemStyle-CssClass="text-center col-qrcode"  />
                                <asp:BoundField DataField="TANK_WEIGHT" HeaderText="นน.ถัง" ItemStyle-CssClass="text-right col-tankweight" DataFormatString="{0:N2}"  />
                                <asp:BoundField DataField="LAST_DATE" HeaderText="วันที่บันทึก" ItemStyle-CssClass="text-center col-grouptype"  />
                                <asp:BoundField DataField="GROUP_TYPE" HeaderText="สถานที่(กลุ่ม)" ItemStyle-CssClass="text-left col-grouptype"  />
                                <asp:BoundField DataField="NAME" HeaderText="สถานที่(ชื่อ)" ItemStyle-CssClass="text-left col-name"  />


                                <asp:BoundField DataField="DT_GROUP" HeaderText="DT_GROUP" HeaderStyle-CssClass="HIDE" ItemStyle-CssClass="HIDE" />
                                <asp:BoundField DataField="GROUP_ID" HeaderText="GROUP_ID" HeaderStyle-CssClass="HIDE" ItemStyle-CssClass="HIDE" />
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
                </div>


                <script>
                    function openSubReport(v) {
                        window.open('SUB/' + v);
                    }
                </script>
            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>
