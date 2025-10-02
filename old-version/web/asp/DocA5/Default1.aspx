<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default1.aspx.vb" Inherits="DocA5_Default1" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title></title>

    <style>
        body {
            margin: 0;
            padding: 0;
            /*A4 = 29.12cm*/
            width: 2400px;
            height: 1800px;
            /*overflow: hidden;*/
            border: solid 1px #f2f2f2;
            zoom:0.3;
            font-size: 22pt;
        }
        .font-1{
            font-size: 28pt;
        }

        #img1 {
            width: 100%;
        }

        #dvbody {
            position: absolute;
            left: 0;
            top: 0;
            width: 2400px;
            height: 1800px;
            /*background: rgba(255, 0, 0, 0.1);*/
        }
        #btnExport{
            position:absolute;
        }
    </style>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/1.8.3/jquery.min.js" ></script>
    <script type="text/javascript" src="https://github.com/niklasvh/html2canvas/releases/download/v1.0.0-alpha.8/html2canvas.min.js"></script>

    <script type="text/javascript">
        function ConvertToImage(btnExport) {
            html2canvas($("#dvTable")[0]).then(function (canvas) {
                var base64 = canvas.toDataURL();
                $("[id*=hfImageData]").val(base64);
                __doPostBack(btnExport.name, "");
            });
            return false;
        }
    </script>

</head>
<body>
    <form id="form1" runat="server">
        <div id="dvTable">
            <asp:Panel ID="wordcloud2" runat="server">
                <div>
                    <img id="img1" src="imgs_master/doc011.jpg" />
                    <div id="dvbody">

                        <table style="margin-top:95px; width:100%;" class="font-1">
                            <tr>
                                <td style="width:380px;"></td>
                                <td style="width:1500px;"><asp:Label ID="lblBOOK_NO" runat="server" Text="001"></asp:Label></td>
                                <td><asp:Label ID="lblDOC_NO" runat="server" Text="001"></asp:Label></td>
                            </tr>
                        </table>

                        <table style="margin-top:375px; width:100%;">
                            <tr>
                                <td style="width:465px;"></td>
                                <td style="width:570px;"><asp:Label ID="lblCAR_NO" runat="server" Text="ทะเบียนรถ"></asp:Label></td>
                                <td style="width:685px;"><asp:Label ID="lblDRIVER" runat="server" Text="พนักงานขับรถ"></asp:Label></td>
                                <td style="width:400px;"><asp:Label ID="lblDRIVER_PHONE" runat="server" Text="เบอร์โทรศัพท์"></asp:Label></td>
                                <td style="width:250px;"></td>
                            </tr>
                        </table>

                        <table style="margin-top:40px; width:100%;">
                            <tr>
                                <td style="width:550px;"></td>
                                <td style="width:1170px;"><asp:Label ID="lblWORKER" runat="server" Text="WORKER"></asp:Label></td>
                                <td style="width:400px;"><asp:Label ID="lblWORKER_PHONE" runat="server" Text="PHONE"></asp:Label></td>
                                <td style="width:250px;"></td>
                            </tr>
                        </table>

                        <table style="margin-top:395px; width:100%;">
                            <tr>
                                <td style="width:270px;"></td>
                                <td style="width:155px;"><asp:Label ID="Label1" runat="server" Text="99/99/9999"></asp:Label></td>
                                <td style="width:485px;text-align:center;"><asp:Label ID="Label2" runat="server" Text="โรงพยาบาล"></asp:Label></td>
                                <td style="width:180px;text-align:center;"><asp:Label ID="Label3" runat="server" Text="99:99"></asp:Label></td>
                                <td style="width:180px;text-align:center;"><asp:Label ID="Label4" runat="server" Text="99:99"></asp:Label></td>
                                <td style="width:230px;text-align:center;"><asp:Label ID="Label5" runat="server" Text="99,999.99"></asp:Label></td>
                                <td style="width:420px;text-align:center;"><asp:Label ID="Label6" runat="server" Text="ลายเซ็นต์"></asp:Label></td>
                                <td style="width:200px;text-align:center;"><asp:Label ID="Label7" runat="server" Text="ลายเซ็นต์"></asp:Label></td>
                                <td style="width:250px;"></td>
                            </tr>
                        </table>

                       <table style="margin-top:135px; width:100%;">
                            <tr>
                                <td style="width:465px;"></td>
                                <td style="width:1150px;"><asp:Label ID="Label8" runat="server" Text="ชื่อพนักงานขับรถ"></asp:Label></td>
                                <td style="width:400px;text-align:center;"><asp:Label ID="Label9" runat="server" Text="โรงพยาบาล"></asp:Label></td>
                                <td style="width:250px;"></td>
                            </tr>
                        </table>

                       <table style="margin-top:98px; width:100%;">
                            <tr>
                                <td style="width:390px;"></td>
                                <td style="width:680px;"><div style="height:100px;"><asp:Label ID="Label10" runat="server" Text="โรงงานกำจัดมูลฝอย"></asp:Label></div></td>
                                <td style="width:750px;"><div style="height:100px;"><asp:Label ID="Label14" runat="server" Text="ที่อยู่โรงงานกำจัดมูลฝอย ที่อยู่โรงงานกำจัดมูลฝอย ที่อยู่โรงงานกำจัดมูลฝอย ที่อยู่โรงงานกำจัดมูลฝอย ที่อยู่โรงงานกำจัดมูลฝอย"></asp:Label></div></td>
                                <td style="width:30px;"></td>
                            </tr>
                        </table>


                       <table style="margin-top:40px; width:100%;">
                            <tr>
                                <td style="width:1150px;"></td>
                                <td style="width:300px;text-align:center;"><asp:Label ID="Label15" runat="server" Text="99,999.99"></asp:Label></td>
                                <td style="width:250px;"></td>
                            </tr>
                        </table>

                       <table style="margin-top:40px; width:100%;">
                            <tr>
                                <td style="width:350px;"></td>
                                <td style="width:470px;"><asp:Label ID="Label12" runat="server" Text="พนักงาน-โรงงานกำจัดมูลฝอย"></asp:Label></td>
                                <td style="width:300px;"><asp:Label ID="Label13" runat="server" Text="ลายเซ็นต์"></asp:Label></td>
                                <td style="width:300px;"><asp:Label ID="Label11" runat="server" Text="ลายเซ็นต์"></asp:Label></td>
                                <td style="width:410px;"></td>
                            </tr>
                        </table>





                    </div>
                </div>
            </asp:Panel> 
        </div>

        <asp:HiddenField ID="hfImageData" runat="server" />
        <asp:HiddenField ID="hidUID" runat="server" />
        <asp:Button ID="btnExport" Text="Export to Image" runat="server" UseSubmitBehavior="false" OnClick="ExportToImage" OnClientClick="return ConvertToImage(this)" />
    </form>        
</body>
</html>
