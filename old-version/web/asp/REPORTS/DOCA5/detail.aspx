<%@ Page Language="VB" AutoEventWireup="false" CodeFile="detail.aspx.vb" Inherits="REPORTS_DOCA5_detail" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title></title>
    <style>
        @page               { margin: 5mm;padding: 0; }
        .body               { width: 21cm; margin: 0 auto; }
        /* footer              { position: absolute;bottom: 0; width: 21cm; padding-bottom: 30px; } */
        footer              { padding-top:50px; }
        footer td           { text-align: center; }
        header              { padding-top: 1px; }
        header h1           { font-size: 1.3em; }
        header h3           { font-size: 1.0em; }
    
        .text-center        { text-align: center; }
        .text-right         { text-align: right; }
        .bolder             { font-weight:bolder; }

        .dvTABLE            { padding: 0; padding-top: 15px; }
        .dvTABLE th         { border: solid 1px rgb(165, 165, 165) }
        .dvTABLE td         { border: solid 1px rgb(165, 165, 165) }
        table               { width: 100%; border-collapse: collapse; }
        .h5                 { font-size: 1.2em; font-weight: bolder; }
        .h6                 { font-size: 1.0em; font-weight: bolder; }
        .h7                 { font-size: 0.8em; font-weight: normal;}
        .col1               { width: 35px; }
        .col2               { width: 85px; }
        .col3               { width: 120px; }
        .col4               { width: 85px; }
        .col5               { width: 110px; }
        .col6               { width: 110px; }    
        /* .col7               { width: 100%; }     */
        .font-1             { font-size:9pt; }
        .font-2             { font-size:12pt; font:bold; padding:5px 0px; }
        h1,h3               { padding:5px 0px; margin:0; } 
        .note1              { font-size:5pt; } 
        td                  { padding:0px 10px; } 
        .HIDE               { display:none; }
        .no-border          { border:none;}
        .total              { font-size:12pt; font-weight:bold; }
        .row-act            { cursor:pointer; }
        .row-act:hover      { background:#f3f3f3; cursor:pointer; }
    </style>
</head>
<body>
    <form id="form1" runat="server">


        <div class="body">
            <header>
                <!-- <img src="../../../imgs/thaien.jpg" width="800" alt=""> -->
                <h1>THAI ENVIRONMENT SYSTEMS LTD., PART.</h1>
                <h3 style="border-bottom: double 3px gray;">
                    <div class="font-1">112/45 Moo 6, Bangchak, Phrapradaeng, SamutPrakan 10130 Thailand</div>
                    <!-- <div class="font-2">สำนักงานใหญ่ ไทยเอ็นไวรอนเม็นท์ซีสเท็มส์</div> -->
                    <!-- <div class="font-1">112/45 หมู่ 6 ตำบลบางจาก อำเภอพระประแดง จังหวัดสมุทรปราการ 10130 ประเทศไทย</div>                 -->
                    <div class="font-1">TEL : (02)817-5950-3&nbsp;&nbsp;&nbsp;FAX : (02)817-7183&nbsp;&nbsp;&nbsp;E-MAIL : eqm@thaien.co.th</div>
                </h3>
            </header>

            <section>
                <div class="h5 text-center">โครงการบริหารจัดการมูลฝอยติดเชื้อ (โรงพยาบาล)</div>
                <div class="h6 text-center">ใบตรวจรับน้ำหนักมูลฝอยติดเชื้อ <asp:Label ID="lblHOS" runat="server" Text=""></asp:Label> </div>
                <div class="h7 text-center"><asp:Label ID="lblWHERE" runat="server" Text="ระหว่างวันที่ 01/01/2000 ถึงวันที่ 01/01/2000"></asp:Label></div>
                <div class="h7 dvTABLE">
                    <asp:GridView ID="gv1" runat="server" AutoGenerateColumns="False">
                        <Columns>
                            <asp:BoundField DataField="NO" HeaderText="ลำดับ" ItemStyle-CssClass="text-center" />
                            <asp:BoundField DataField="DOC_DATE1" HeaderText="วันที่" ItemStyle-CssClass="text-center"/>
                            <asp:BoundField DataField="REF_NO" HeaderText="เอกสารอ้างอิง" />
                            <asp:BoundField DataField="TANK_WEIGHT" HeaderText="น้ำหนักถัง(กก.)" ItemStyle-CssClass="text-right"/>
                            <asp:BoundField DataField="WASTE_WEIGHT" HeaderText="น้ำหนักมูลฝอย(กก.)" ItemStyle-CssClass="text-right" />
                            <asp:BoundField DataField="TANK_WASTE_WEIGHT" HeaderText="น้ำหนักมูลฝอยรวมถัง(กก.)" ItemStyle-CssClass="text-right" />
                            <asp:BoundField DataField="NOTE" HeaderText="หมายเหตุ" />
                            <asp:BoundField DataField="DOC_NO" HeaderText="DOC_NO" HeaderStyle-CssClass="HIDE" ItemStyle-CssClass="HIDE" />
                        </Columns>
                    </asp:GridView>
                </div>
            </section>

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
            function openSubReport(i) {
                window.open('detail_sub.aspx?no=' + i);
            }
        </script>

    </form>
</body>
</html>
