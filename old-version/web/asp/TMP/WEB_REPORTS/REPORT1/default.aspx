<%@ Page Language="vb" AutoEventWireup="false" CodeBehind="default.aspx.vb" Inherits="PDF.WebForm6" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>T.E.S.GROUP</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8" />
    <style>
        @page {
            margin:0px;
            padding:0px;
        }
        @media print {
            html{
                background-color:white;
            }
            .body{
                width:21cm;
                height:29.7cm;
                margin:0px;
                padding:0px;
                background-color:white;
                font-size:10pt;
            }
        }
        @media screen {
            html{
                background-color:#e5e5e5;
            }
            .body{
                width:21cm;
                height:29.7cm;
                padding:0px;
                margin:30px auto;
                margin-bottom:50px;
                background-color:white;
                box-shadow:0px 0px 30px #bababa;
                font-size:10pt;
                zoom:2;
            }
        }
        .body-padd{
            padding:0.5cm;
        }
        .padd-1{
            padding:0;
            margin:0;
        }
        .padd-2{
            padding:0;
            margin:0;
        }
        .padd-3{
            padding:0;
            margin:0;
        }
        .address{
            font-size: 5pt;
            padding-bottom:5px;
            margin:15px 0px;
            margin-top:10px;
            border-bottom:3px double black;
        }
        .dv-gv1{
            margin:15px 0px;
        }
        #gv1{
            width:100%;
            margin:0 auto;
            border-collapse:collapse;
        }
        .dv-sign{
            width:18cm;
            margin:0 auto;
            margin-top:50px;
        }
        .tb-sign{
            width:100%;
            text-align:center;
        }
        .dv-pageofpage{
            font-size:5pt;
            height:0px;
            text-align:right;
        }
        .left{
            text-align:left;
        }
        .right{
            text-align:right;
        }
        .center{
            text-align:center
        }
        td{
            padding: 5px;
        }
        .total{
            font-weight:bold;
            font-size:10pt;
        }
    </style>
</head>
<body>
    <form id="form1" runat="server">
        <asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>
        <asp:UpdatePanel ID="UpdatePanel1" runat="server">
            <ContentTemplate>
                <div class="body">
                    <div class="body-padd">
                        <header>
                            <div class="dv-pageofpage">
                                <asp:Label ID="lblTXTPRINTDATE" runat="server" Text="วันที่พิมพ์. 25/12/2020 13:15:00"></asp:Label>
                                <br />
                                <asp:Label ID="lblTXTPAGEOFPAGES" runat="server" Text="หน้า. 1/1"></asp:Label>
                            </div>
                            <h3 class="padd-1">THAI ENVIRONMENT SYSTEMS LTD., PART.</h3>
                            <div class="address">
                                <div>112/45 Moo 6, Bangchak, Phrapradaeng, SamutPrakan 10130 Thailand</div>
                                <div>TEL : (02)817-5950-3   FAX : (02)817-7183   E-MAIL : eqm@thaien.co.th</div>
                            </div>
                            <h3 class="padd-2 center"><asp:Label ID="lblTXTHEAD" runat="server" Text="โครงการบริหารจัดการมูลฝอยติดเชื้อ (โรงพยาบาล)" CssClass="padd-2"></asp:Label></h3>
                            <h3 class="padd-3 center"><asp:Label ID="lblTXTHEAD_HOS" runat="server" Text="ใบตรวจรับน้ำหนักมูลฝอยติดเชื้อ ของ โรงพยาบาลค่ายสมเด็จพระนเรศวรมหาราช"></asp:Label></h3>
                        </header>

                        <div class="dv-gv1">
                            <asp:GridView ID="gv1" runat="server"></asp:GridView>
                        </div>

                        <footer class="dv-sign">
                            <table class="tb-sign">
                                <tr>
                                    <td>......................................................................</td>
                                    <td>......................................................................</td>
                                </tr>
                                <tr>
                                    <td><asp:Label ID="lblTXTSIGN1" runat="server" Text="ผู้จัดทำ"></asp:Label></td>
                                    <td><asp:Label ID="lblTXTSIGN2" runat="server" Text="ผู้ตรวจสอบ"></asp:Label></td>
                                </tr>
                            </table>
                        </footer>
                    </div>
                </div>

            <asp:Literal ID="ltr1" runat="server"></asp:Literal>

            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>

