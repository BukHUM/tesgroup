<%@ Page Language="VB" AutoEventWireup="false" CodeFile="Default.aspx.vb" Inherits="REPORTS_DOCA5_doc_Default" %>

<!DOCTYPE html>

<html xmlns="http://www.w3.org/1999/xhtml">
<head runat="server">
    <title>TES. DOCUMENT</title>
    <style>
        @media print{
            body{
                background-color:white;
            }
            .docA5{
                width:20.5cm;
                margin:0 auto ;
            }
            #Image1{
                width:100%;
                padding:0px;
                box-shadow:none;
            }
        }
        @media screen {
            body{
                background-color:#e1e1e1;
            }
            .docA5{
                width:20.5cm;
                margin:0 auto ;
            }
            #Image1{
                background-color:white;
                width:100%;
                padding:15px;
                box-shadow:0px 0px 15px #d3d3d3;
            }
        }
    </style>
</head>
<body>
    <form id="form1" runat="server">
    <div class="docA5">
        <asp:Image ID="Image1" runat="server" />
    </div>
    </form>
</body>
</html>
