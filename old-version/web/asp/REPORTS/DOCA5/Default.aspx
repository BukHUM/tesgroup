<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default.aspx.vb" Inherits="REPORTS_DOCA5_Default" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>TES. DOCUMENT</title>
    <style>
        @media screen {
            body{
                background-color:#e1e1e1;
            }
            .dvIMG {
                width: 80%;
                margin: 0 auto;
            }

            img {
                width: 100%;
                margin: 15px 0px;
                padding: 15px;
                background-color:white;
                box-shadow: 0px 0px 15px #d3d3d3;
                cursor:pointer;
            }
        }

        @media print {
            body{
                margin:0;
                padding:0;
                background-color:white;
            }
            .dvIMG {
                width:20.5cm;
                margin:0 auto ;
            }

            img,.image {
                width: calc(100% - 30px);
                padding: 15px;
                padding-top:35px;
                background-color:white;
                box-shadow: 0px 0px 0px white;
                cursor:default;
                border-top:solid 1px #efefef;
            }
        }


    </style>
    <script>
        function openDoc(i, docno) {
            var arrPATH = ["doc011", "doc012", "doc02", "doc03", "doc04", "doc05"];
            window.open('doc/?doc=' + arrPATH[i] + '&no=' + docno);
        }
        function openDocDTL(i, docno) {
            
            window.open('doc/?doc=detail' + i + '&no=' + docno);
        }
    </script>
</head>
<body>
    <form id="form1" runat="server">
        <asp:ScriptManager ID="ScriptManager1" runat="server"></asp:ScriptManager>
        <asp:UpdatePanel ID="UpdatePanel1" runat="server">
            <ContentTemplate>
                <div class="dvIMG">
                    <asp:Literal ID="ltr1" runat="server"></asp:Literal>
                </div>
            </ContentTemplate>
        </asp:UpdatePanel>
    </form>
</body>
</html>
