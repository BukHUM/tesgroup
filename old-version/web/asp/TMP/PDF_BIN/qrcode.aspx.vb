Imports System.Drawing
Imports System.IO
Imports iTextSharp.text
Imports iTextSharp.text.pdf
Imports iTextSharp.tool.xml
Imports QRCoder
Imports Rectangle = System.Drawing.Rectangle

Public Class WebForm2
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(ByVal sender As Object, ByVal e As System.EventArgs) Handles Me.Load
        If Not IsPostBack Then
            LOAD_DATA()
        End If
    End Sub


    Private Sub LOAD_DATA()
        'Dim id As String = Request.QueryString("id") & ""
        'Dim qr As String = Request.QueryString("qr") & ""
        Dim buy_id As String = Session("buy_id") & ""
        Dim qr As String = Session("qr") & ""
        Dim pf As String = Session("pf") & "" 'pre fix

        Session.Remove("buy_id")
        Session.Remove("qr")
        Session.Remove("pf")

        'buy_id = 63


        If buy_id & qr = "" Then Exit Sub

        If pf = "" Then pf = "bin" 'pre fix

        Dim SQL As String = "select qrcode from tb_tank_qrcde where buy_id = " & buy_id & " and inactive = 0"
        If Left(qr, 1) = "#" Then
            SQL = "select qrcode from tb_tank_qrcde where qrcode = '" & qr & "' and inactive = 0"
        Else
            If qr <> "" Then
                Dim dtTMP As DataTable = Utilities.CONNECTDATABASE("select * from tb_qrcode_pre_fix where inactive = 0 and qrcode_pre_fix_code = '" & pf & "'")
                Dim tbNAME As String = ""
                If dtTMP.Rows.Count > 0 Then
                    Dim prefix As String = "'" & dtTMP.Rows(0)("qrcode_pre_fix_id") & "-" '  "'01-"
                    tbNAME = dtTMP.Rows(0)("use_table") & ""
                    Dim arr As String() = qr.Split(",")
                    qr = ""
                    For a = 0 To arr.Length - 1
                        If qr <> "" Then qr &= ","
                        qr &= prefix & Val(arr(a)).ToString("0000000") & "'"
                    Next
                End If
                SQL = "select qrcode from " & tbNAME & " where qrcode in (" & qr & ") and inactive = 0"
            End If
        End If
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        If dt.Rows.Count <= 0 Then Exit Sub

        'Dim dt As New DataTable
        'dt.Columns.Add("QRCODE")
        'For x = 0 To 50
        '    dt.Rows.Add("01-" & x.ToString("0000000"))
        'Next


        Dim dtCOL As New DataTable
        dtCOL.Columns.Add("COL_ID1")
        dtCOL.Columns.Add("COL_ID2")
        dtCOL.Columns.Add("COL_ID3")

        dtCOL.Columns.Add("COL_URL1")
        dtCOL.Columns.Add("COL_URL2")
        dtCOL.Columns.Add("COL_URL3")

        Dim host As String = Utilities.host_pdf
        Dim URL As String = ""
        Dim html As String = "<style>table {border-collapse: collapse;} td {border:solid 1px #ededed;padding:0px; height:7.423cm; width:6.94cm;} img {width:200px;} .center {text-align:center;} .title-1 {font-weight:bold;font-size:16pt;} .detail-1 {font-weight:bold;font-size:13pt;padding-top:10px;}</style> <table>" 'width:242px;
        Dim i As Integer
        Dim rows As Double = dt.Rows.Count - 1

        For i = 0 To rows
            'Dim tmp As String = "<style>td { border:solid 1px #e2e2e2; }</style> <table><tr><td>COL1</td><td>COL2</td><td>COL3</td>"
            Dim COL_ID1 As String = ""
            Dim COL_ID2 As String = ""
            Dim COL_ID3 As String = ""

            Dim COL_URL1 As String = ""
            Dim COL_URL2 As String = ""
            Dim COL_URL3 As String = ""

            Dim html1 As String = ""
            Dim html2 As String = ""
            Dim html3 As String = ""

            If i <= rows Then COL_ID1 = dt.Rows(i)("QRCODE") & "" ': i += 1
            If i <= rows Then COL_ID2 = dt.Rows(i)("QRCODE") & "" ': i += 1
            If i <= rows Then COL_ID3 = dt.Rows(i)("QRCODE") & ""

            If COL_ID1 <> "" Then COL_URL1 = SAVE_IMAGE_QRCODE(COL_ID1)
            If COL_ID2 <> "" Then COL_URL2 = SAVE_IMAGE_QRCODE(COL_ID2)
            If COL_ID3 <> "" Then COL_URL3 = SAVE_IMAGE_QRCODE(COL_ID3)

            If COL_URL1 <> "" Then html1 = getHTML(COL_ID1)
            If COL_URL2 <> "" Then html2 = getHTML(COL_ID2)
            If COL_URL3 <> "" Then html3 = getHTML(COL_ID3)

            html &= "<tr><td>" & html1 & "</td><td>" & html2 & "</td><td>" & html3 & "</td></tr>"


            'Exit For
            'dtCOL.Rows().Add(COL_ID1, COL_ID2, COL_ID3, COL_URL1, COL_URL2, COL_URL3)
        Next

        html &= "</table>"
        LOAD_PDF(html)





        'gv1.DataSource = dtCOL
        'gv1.DataBind()





        'Dim html_ As String = "<img src='" & host & "/PDF_BIN/qrcodes/01-0000010.png' style='width:200px;' alt='Alternate Text' /> <br /><div>" & host & "/PDF_BIN/qrcodes/01-0000010.png</div>"
        'html1 = "<div style='float:left;width:7cm;height:7cm;text-align:center;border:solid 1px #f7f7f7;'><div style='font-weight:bold;font-size:10pt;'>T.E.S.GROUP</div><img src='qrcodes/01-0000010.png' /><div style='font-weight:bold;font-size:8pt;'>01-0000010</div> <div style='clear:both;'></div>"
        'html_ = "<style>td  { border:solid 1px #e2e2e2; }</style> <table><tr><td>COL1</td><td>COL2</td><td>COL3</td></tr></table>"
        'LOAD_PDF(html1)


    End Sub

    Private Function getHTML(QRCODE_ID As String) As String
        Dim host As String = Utilities.host_pdf
        Dim URL As String = host & "/PDF_BIN/qrcodes/" & QRCODE_ID.Replace("#", "") & ".png"
        Dim html As String = ""
        'html &= "<div style='float:left;width:7cm;height:7cm;text-align:center;border:solid 1px #f7f7f7;'>"
        html &= "<div class='center'>"
        html &= "<div class='title-1'>T.E.S.GROUP</div>"
        html &= "<img src='" & URL & "' />"
        'html &= "<div style='font-weight:bold;font-size:8pt;'>" & URL & "</div>"
        html &= "<div class='detail-1'>QRCODE :&nbsp;" & QRCODE_ID & "</div>"
        html &= "</div>"
        Return html
    End Function

    Private Function SAVE_IMAGE_QRCODE(QRCODE_ID As String) As String
        Dim qrGenerator = New QRCodeGenerator()
        Dim qrCodeData As QRCodeData = qrGenerator.CreateQrCode(QRCODE_ID, QRCodeGenerator.ECCLevel.Q) 'ECCLevel.Q
        Dim qrCode As QRCode = New QRCode(QRCodeData)
        Dim qrCodeImage As Bitmap = qrCode.GetGraphic(10)



        Dim bm As Bitmap = qrCodeImage
        Dim x As Int32 = 180
        Dim y As Int32 = 180
        Dim width As Integer = Val(x)
        Dim height As Integer = Val(y)
        Dim thumb As New Bitmap(width, height)
        Dim g As Graphics = Graphics.FromImage(thumb)
        g.InterpolationMode = Drawing2D.InterpolationMode.HighQualityBicubic
        g.DrawImage(bm, New Rectangle(-22, -22, width + 22, height + 22), New Rectangle(0, 0, bm.Width - 30, bm.Height - 30), GraphicsUnit.Pixel)
        g.Dispose()



        Dim host As String = Utilities.host_pdf
        Dim URL As String = host & "/pdf_bin/qrcodes/" & QRCODE_ID.Replace("#", "") & ".png"
        Dim SAVETO As String = Server.MapPath(".") & "/qrcodes/" & QRCODE_ID.Replace("#", "") & ".png"
        'qrCodeImage.Save(SAVETO, System.Drawing.Imaging.ImageFormat.Png)
        thumb.Save(SAVETO, System.Drawing.Imaging.ImageFormat.Png)
        Return URL
    End Function

    Private Sub LOAD_PDF(html As String)
        Dim HTMLContent As String = html 'hidHTML.Value
        Response.Clear()
        Response.ContentType = "application/pdf"
        Response.AddHeader("content-dispositon", "attachment:filename=QRCODE.pdf")
        Response.Cache.SetCacheability(HttpCacheability.NoCache)

        Dim sr As New StringReader(HTMLContent)
        Dim pdfDoc As New Document(PageSize.A4, 0.0F, 0.0F, 0.0F, 0.0F)
        Dim writer As PdfWriter = PdfWriter.GetInstance(pdfDoc, Response.OutputStream)
        pdfDoc.Open()
        XMLWorkerHelper.GetInstance().ParseXHtml(writer, pdfDoc, sr)
        pdfDoc.Close()
        Response.Write(pdfDoc)
        Response.End()
    End Sub



End Class
