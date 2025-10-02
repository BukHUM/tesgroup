<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default.aspx.vb" Inherits="REPORTS_TANK_POS_BY_NAME_SUB_Default" %>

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
        table               { width:100%; }
        
        header              { padding-top: 1px; }
        header h1           { font-size: 1.3em; }
        header h3           { font-size: 1.0em; }
        h1,h3               { padding:5px 0px; margin:0; } 
        footer              { padding-top:50px; }
        footer td           { text-align: center; }

        #gv1                { font-size:11pt; }
        #gv1 th,td          { padding:3px 10px; }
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
                            <h3></h3>
                            <h2 class="text-center">รายงานแจกแจงถังมูลฝอยตาม <asp:Label ID="lblWHERE" runat="server" Text=""></asp:Label></h2>
                        </h3>
                    </header>

                    <div id="dvGV1">
                        <asp:GridView ID="gv1" runat="server" AutoGenerateColumns="false">
                            <Columns>
                                <asp:BoundField DataField="NO" HeaderText="ลำดับ" ItemStyle-CssClass="text-center" ItemStyle-Width="50"/>
                                <asp:BoundField DataField="ONSITE" HeaderText="สาย(ถัง)"  ItemStyle-CssClass="text-center" ItemStyle-Width="80"/>
                                <asp:BoundField DataField="QR_ID" HeaderText="รหัสโค้ด" ItemStyle-CssClass="text-center" DataFormatString="{0:N0}" ItemStyle-Width="80" />
                                <asp:BoundField DataField="QR" HeaderText="เลขที่คิวอาร์โค้ด" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-center" ItemStyle-Width="150" />
                                <asp:BoundField DataField="LAST_DATE" HeaderText="วันที่บันทึกล่าสุด" HeaderStyle-CssClass="text-center" ItemStyle-CssClass="text-center" ItemStyle-Width="120" />
                                <asp:BoundField DataField="" HeaderText="หมายเหตุ" HeaderStyle-CssClass="text-center" />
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



            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>

