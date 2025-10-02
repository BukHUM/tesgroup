Imports System.Drawing
Imports System.Data
Imports System.IO
Imports iTextSharp.text
Imports iTextSharp.text.pdf
Imports iTextSharp.tool.xml
Imports QRCoder
Imports Rectangle = System.Drawing.Rectangle

Public Class WebForm9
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
        Dim fx As String = Session("fx") & "" ' fix -> 01-1,01-2,...
        Dim pf As String = Session("pf") & "" 'prefix -> bin, emp, car, other, ups, printer, scale, inverter 
        Dim size As Integer = Val(Session("size") & "") 'size -> column= 3,4,6 

        Dim dtSEL As DataTable = Session("dtSEL")

        'size = size.ToUpper.Trim

        'Session.Remove("buy_id")
        'Session.Remove("qr")
        'Session.Remove("pf")

        'buy_id = 63
        If buy_id & fx & pf = "" And IsNothing(dtSEL) Then Exit Sub
        Dim dt As New DataTable
        dt.Columns.Add("QRCODE")
        dt.Columns.Add("DESC")
        dt.Columns.Add("ONSITE")
        dt.Columns.Add("TAG")

        'MsgBox(buy_id)


        If Not IsNothing(dtSEL) Then
            Dim a As Integer = 0
            For a = 0 To dtSEL.Rows.Count - 1
                If dtSEL.Rows(a)("qrcode") & "" <> "" Then
                    If fx <> "" Then fx &= ","
                    fx &= dtSEL.Rows(a)("qrcode") & ""
                End If
            Next
        End If


        Dim qrcode_pre_fix_name As String = ""
        Dim qrcode_pre_fix_id As String = ""



        If fx = "" Then
            Dim SQL As String = ""
            Dim dtTMP As New DataTable
            If pf = "" Then
                If buy_id <> "" Then
                    dtTMP = Utilities.CONNECTDATABASE("select id,group_data from tb_buyitem where inactive = 0 and id = " & buy_id)
                    If dtTMP.Rows.Count > 0 Then
                        If buy_id = dtTMP.Rows(0)("id") & "" Then
                            pf = dtTMP.Rows(0)("group_data") & ""
                        End If
                    End If
                    If pf = "" Then pf = "bin"
                Else
                    pf = "bin"
                End If
            End If
            dtTMP = Utilities.CONNECTDATABASE("select * from tb_qrcode_pre_fix where inactive = 0 and qrcode_pre_fix_code = '" & pf & "'")
            Dim use_table As String = ""
            qrcode_pre_fix_name = ""
            If dtTMP.Rows.Count > 0 Then
                Dim prefix As String = "'" & dtTMP.Rows(0)("qrcode_pre_fix_id") & "-" '  "'01-"
                use_table = dtTMP.Rows(0)("use_table") & ""
                qrcode_pre_fix_name = dtTMP.Rows(0)("qrcode_pre_fix_name") & ""
            Else
                Exit Sub
            End If

            SQL = "select qrcode,'" & qrcode_pre_fix_name & "' as [desc],onsite,tag_company_name as tag from " & use_table & " where buy_id = " & buy_id & " and inactive = 0"
            If pf <> "bin" Then
                SQL = "select qrcode,'" & qrcode_pre_fix_name & "' as [desc],'' as onsite,'' as tag from " & use_table & " where buy_id = " & buy_id & " and inactive = 0"
            End If

            dtTMP = Utilities.CONNECTDATABASE(SQL)
            If dtTMP.Rows.Count <= 0 Then Exit Sub
            For r = 0 To dtTMP.Rows.Count - 1
                Dim qrcode As String = dtTMP.Rows(r)("QRCODE") & ""
                Dim onsite As String = dtTMP.Rows(r)("ONSITE") & ""
                Dim tag As String = dtTMP.Rows(r)("TAG") & ""
                qrcode_pre_fix_name = dtTMP.Rows(r)("DESC") & ""
                dt.Rows.Add(qrcode, qrcode_pre_fix_name, onsite, tag)
                If pf = "bin" Then 'พิมพ์ 2ดวง ต่อ บันทัด
                    dt.Rows.Add(qrcode, qrcode_pre_fix_name, onsite, tag)
                End If
                If pf = "car" Then 'พิมพ์ 3ดวง ต่อ บันทัด
                    dt.Rows.Add(qrcode, qrcode_pre_fix_name, onsite, tag)
                    dt.Rows.Add(qrcode, qrcode_pre_fix_name, onsite, tag)
                End If

            Next
        Else
            Dim arr As String() = fx.Split(",")
            For a = 0 To arr.Length - 1
                'Try
                Dim qr1 As String = arr(a).Trim
                Dim arr1 As String() = qr1.Split("-")
                Dim qrNO As String = arr1(arr1.Length - 1)
                qrcode_pre_fix_id = qr1.Replace("-" & qrNO, "")
                'Dim newQR As String = qrcode_pre_fix_id & "-" & Val(arr1(1)).ToString("0000000")
                qrcode_pre_fix_name = ""
                Dim use_table As String = ""
                Dim SQL As String = "select qrcode_pre_fix_name,use_table from tb_qrcode_pre_fix where inactive = 0 and qrcode_pre_fix_id = '" & qrcode_pre_fix_id & "'"
                Dim dttmp As DataTable = Utilities.CONNECTDATABASE(SQL)
                If dttmp.Rows.Count > 0 Then
                    qrcode_pre_fix_name = dttmp.Rows(0)("qrcode_pre_fix_name") & ""
                    use_table = dttmp.Rows(0)("use_table") & ""
                End If
                If use_table <> "" Then
                    Dim COL_ONSITE As String = ",'' as onsite,'' as tag"
                    If use_table = "tb_tank_qrcde" Then
                        COL_ONSITE = ",onsite,tag_company_name as tag"
                    End If
                    'SQL = "select qrcode" & COL_ONSITE & " from " & use_table & " where inactive = 0 and qrcode = '" & newQR & "'"
                    SQL = "select qrcode" & COL_ONSITE & " from " & use_table & " where inactive = 0 and qrcode = '" & qr1 & "'"
                    dttmp = Utilities.CONNECTDATABASE(SQL)
                    If dttmp.Rows.Count > 0 Then
                        Dim onsite As String = dttmp.Rows(0)("ONSITE") & ""
                        Dim tag As String = dttmp.Rows(0)("TAG") & ""
                        'dt.Rows.Add(newQR, qrcode_pre_fix_name, onsite, tag)
                        dt.Rows.Add(qr1, qrcode_pre_fix_name, onsite, tag)
                        If use_table = "tb_tank_qrcde" Then
                            'dt.Rows.Add(newQR, qrcode_pre_fix_name, onsite, tag)
                            dt.Rows.Add(qr1, qrcode_pre_fix_name, onsite, tag)
                        End If
                    End If
                End If
                'Catch ex As Exception
                '    dt.Rows.Add(arr(a).Trim)
                'End Try
            Next
        End If

        'Dim dt As New DataTable
        'dt.Columns.Add("QRCODE")
        'For x = 0 To 50
        '    dt.Rows.Add("01-" & x.ToString("0000000"))
        'Next


        'Dim dtCOL As New DataTable
        'dtCOL.Columns.Add("COL_ID1")
        'dtCOL.Columns.Add("COL_ID2")
        'dtCOL.Columns.Add("COL_ID3")
        'dtCOL.Columns.Add("COL_ID4")
        'dtCOL.Columns.Add("COL_ID5")
        'dtCOL.Columns.Add("COL_ID6")

        'dtCOL.Columns.Add("COL_URL1")
        'dtCOL.Columns.Add("COL_URL2")
        'dtCOL.Columns.Add("COL_URL3")
        'dtCOL.Columns.Add("COL_URL4")
        'dtCOL.Columns.Add("COL_URL5")
        'dtCOL.Columns.Add("COL_URL6")

        'Dim dtDESC As New DataTable
        'dtDESC.Columns.Add("COL_ID1")
        'dtDESC.Columns.Add("COL_ID2")
        'dtDESC.Columns.Add("COL_ID3")
        'dtDESC.Columns.Add("COL_ID4")
        'dtDESC.Columns.Add("COL_ID5")
        'dtDESC.Columns.Add("COL_ID6")

        Dim urlFont As String = Request.Url.Authority & "/fonts/LeelaUIb.ttf"
        'MsgBox(urlFont)
        'Response.Redirect(urlFont)

        Dim host As String = Utilities.host_pdf
        Dim URL As String = ""
        Dim html As String = ""
        Dim i As Integer
        Dim rows As Double = dt.Rows.Count - 1

        Dim QR_COL3 As String = "<style>table {border-collapse: collapse;} td {border:solid 1px #d9d9d9;padding:0px; height:7.37cm; width:7.00cm;} img {height:4.90cm;} .center {text-align:center;} .title-1 {padding-top:3px;font-weight:bold;font-size:11pt;font-family:tahoma;} .title-1 span {color:black;font-size:16px;} .detail-1 {font-weight:bold;font-size:12pt;padding-top:5px;} .detail-desc {font-weight:bold;font-size:8pt;font-family:tahoma;} .new-page {height:5cm;}  </style><div style='padding: 1mm 1mm;'> <table>"
        Dim QR_COL4 As String = "<style>table {border-collapse: collapse;} td {border:solid 1px #d9d9d9;padding:0px; height:5.90cm; width:5.25cm;} img {height:3.90cm;} .center {text-align:center;} .title-1 {padding-top:3px;font-weight:bold;font-size:10pt;font-family:tahoma;} .title-1 span {color:black;font-size:16px;} .detail-1 {font-weight:bold;font-size:12pt;padding-top:5px;} .detail-desc {font-weight:bold;font-size:8pt;font-family:tahoma;}  </style><div style='padding: 1mm 1mm;'> <table>"
        Dim QR_COL6 As String = "<style>table {border-collapse: collapse;} td {border:solid 1px #d9d9d9;padding:0px; height:4.208cm; width:3.415cm;} img {width:2.40cm;} .center {text-align:center;} .title-1 {padding-top:3px;font-weight:bold;font-size:11pt;font-family:tahoma;} .title-1 span {color:black;font-size:16px;} .detail-1 {font-weight:bold;font-size:9pt;padding-top:5px;} .detail-desc {font-weight:bold;font-size:7pt;padding-top:5px;font-family: tahoma;}  </style><div style='padding: 1mm 1mm;'> <table>"
        html = QR_COL6

        If size = 3 Then html = QR_COL3
        If size = 4 Then html = QR_COL4

        'MsgBox(html)
        Dim rowFix As Integer = 0

        For i = 0 To rows
            'Dim tmp As String = "<style>td { border:solid 1px #e2e2e2; }</style> <table><tr><td>COL1</td><td>COL2</td><td>COL3</td>"
            Dim COL_ID1 As String = ""
            Dim COL_ID2 As String = ""
            Dim COL_ID3 As String = ""
            Dim COL_ID4 As String = ""
            Dim COL_ID5 As String = ""
            Dim COL_ID6 As String = ""

            Dim COL_URL1 As String = ""
            Dim COL_URL2 As String = ""
            Dim COL_URL3 As String = ""
            Dim COL_URL4 As String = ""
            Dim COL_URL5 As String = ""
            Dim COL_URL6 As String = ""

            Dim COL_DESC1 As String = ""
            Dim COL_DESC2 As String = ""
            Dim COL_DESC3 As String = ""
            Dim COL_DESC4 As String = ""
            Dim COL_DESC5 As String = ""
            Dim COL_DESC6 As String = ""

            Dim COL_ONSITE1 As String = ""
            Dim COL_ONSITE2 As String = ""
            Dim COL_ONSITE3 As String = ""
            Dim COL_ONSITE4 As String = ""
            Dim COL_ONSITE5 As String = ""
            Dim COL_ONSITE6 As String = ""

            Dim COL_TAG1 As String = ""
            Dim COL_TAG2 As String = ""
            Dim COL_TAG3 As String = ""
            Dim COL_TAG4 As String = ""
            Dim COL_TAG5 As String = ""
            Dim COL_TAG6 As String = ""


            Dim html1 As String = ""
            Dim html2 As String = ""
            Dim html3 As String = ""
            Dim html4 As String = ""
            Dim html5 As String = ""
            Dim html6 As String = ""

            If size = 3 Then
                If i <= rows Then COL_ID1 = dt.Rows(i)("QRCODE") & "" : COL_DESC1 = dt.Rows(i)("DESC") & "" : COL_ONSITE1 = dt.Rows(i)("ONSITE") & "" : COL_TAG1 = dt.Rows(i)("TAG") & "" : i += 1
                If i <= rows Then COL_ID2 = dt.Rows(i)("QRCODE") & "" : COL_DESC2 = dt.Rows(i)("DESC") & "" : COL_ONSITE2 = dt.Rows(i)("ONSITE") & "" : COL_TAG2 = dt.Rows(i)("TAG") & "" : i += 1
                If i <= rows Then COL_ID3 = dt.Rows(i)("QRCODE") & "" : COL_DESC3 = dt.Rows(i)("DESC") & "" : COL_ONSITE3 = dt.Rows(i)("ONSITE") & "" : COL_TAG3 = dt.Rows(i)("TAG") & ""

                If COL_ID1 <> "" Then COL_URL1 = SAVE_IMAGE_QRCODE(COL_ID1)
                If COL_ID2 <> "" Then COL_URL2 = SAVE_IMAGE_QRCODE(COL_ID2)
                If COL_ID3 <> "" Then COL_URL3 = SAVE_IMAGE_QRCODE(COL_ID3)

                If COL_URL1 <> "" Then html1 = getHTML(COL_ID1, COL_DESC1, COL_ONSITE1, COL_TAG1)
                If COL_URL2 <> "" Then html2 = getHTML(COL_ID2, COL_DESC2, COL_ONSITE2, COL_TAG2)
                If COL_URL3 <> "" Then html3 = getHTML(COL_ID3, COL_DESC3, COL_ONSITE3, COL_TAG3)

                html &= "<tr><td>" & html1 & "</td><td>" & html2 & "</td><td>" & html3 & "</td></tr>"
            Else
                If size = 4 Then
                    If i <= rows Then COL_ID1 = dt.Rows(i)("QRCODE") & "" : COL_DESC1 = dt.Rows(i)("DESC") & "" : COL_ONSITE1 = dt.Rows(i)("ONSITE") & "" : COL_TAG1 = dt.Rows(i)("TAG") & "" : i += 1
                    If i <= rows Then COL_ID2 = dt.Rows(i)("QRCODE") & "" : COL_DESC2 = dt.Rows(i)("DESC") & "" : COL_ONSITE2 = dt.Rows(i)("ONSITE") & "" : COL_TAG2 = dt.Rows(i)("TAG") & "" : i += 1
                    If i <= rows Then COL_ID3 = dt.Rows(i)("QRCODE") & "" : COL_DESC3 = dt.Rows(i)("DESC") & "" : COL_ONSITE3 = dt.Rows(i)("ONSITE") & "" : COL_TAG3 = dt.Rows(i)("TAG") & "" : i += 1
                    If i <= rows Then COL_ID4 = dt.Rows(i)("QRCODE") & "" : COL_DESC4 = dt.Rows(i)("DESC") & "" : COL_ONSITE4 = dt.Rows(i)("ONSITE") & "" : COL_TAG4 = dt.Rows(i)("TAG") & ""

                    If COL_ID1 <> "" Then COL_URL1 = SAVE_IMAGE_QRCODE(COL_ID1)
                    If COL_ID2 <> "" Then COL_URL2 = SAVE_IMAGE_QRCODE(COL_ID2)
                    If COL_ID3 <> "" Then COL_URL3 = SAVE_IMAGE_QRCODE(COL_ID3)
                    If COL_ID4 <> "" Then COL_URL4 = SAVE_IMAGE_QRCODE(COL_ID4)

                    If COL_URL1 <> "" Then html1 = getHTML(COL_ID1, COL_DESC1, COL_ONSITE1, COL_TAG1)
                    If COL_URL2 <> "" Then html2 = getHTML(COL_ID2, COL_DESC2, COL_ONSITE2, COL_TAG2)
                    If COL_URL3 <> "" Then html3 = getHTML(COL_ID3, COL_DESC3, COL_ONSITE3, COL_TAG3)
                    If COL_URL4 <> "" Then html4 = getHTML(COL_ID4, COL_DESC4, COL_ONSITE4, COL_TAG4)

                    html &= "<tr><td>" & html1 & "</td><td>" & html2 & "</td><td>" & html3 & "</td><td>" & html4 & "</td></tr>"
                Else
                    If i <= rows Then COL_ID1 = dt.Rows(i)("QRCODE") & "" : COL_DESC1 = dt.Rows(i)("DESC") & "" : COL_ONSITE1 = dt.Rows(i)("ONSITE") & "" : COL_TAG1 = dt.Rows(i)("TAG") & "" : i += 1
                    If i <= rows Then COL_ID2 = dt.Rows(i)("QRCODE") & "" : COL_DESC2 = dt.Rows(i)("DESC") & "" : COL_ONSITE2 = dt.Rows(i)("ONSITE") & "" : COL_TAG2 = dt.Rows(i)("TAG") & "" : i += 1
                    If i <= rows Then COL_ID3 = dt.Rows(i)("QRCODE") & "" : COL_DESC3 = dt.Rows(i)("DESC") & "" : COL_ONSITE3 = dt.Rows(i)("ONSITE") & "" : COL_TAG3 = dt.Rows(i)("TAG") & "" : i += 1
                    If i <= rows Then COL_ID4 = dt.Rows(i)("QRCODE") & "" : COL_DESC4 = dt.Rows(i)("DESC") & "" : COL_ONSITE4 = dt.Rows(i)("ONSITE") & "" : COL_TAG4 = dt.Rows(i)("TAG") & "" : i += 1
                    If i <= rows Then COL_ID5 = dt.Rows(i)("QRCODE") & "" : COL_DESC5 = dt.Rows(i)("DESC") & "" : COL_ONSITE5 = dt.Rows(i)("ONSITE") & "" : COL_TAG5 = dt.Rows(i)("TAG") & "" : i += 1
                    If i <= rows Then COL_ID6 = dt.Rows(i)("QRCODE") & "" : COL_DESC6 = dt.Rows(i)("DESC") & "" : COL_ONSITE6 = dt.Rows(i)("ONSITE") & "" : COL_TAG6 = dt.Rows(i)("TAG") & ""

                    If COL_ID1 <> "" Then COL_URL1 = SAVE_IMAGE_QRCODE(COL_ID1)
                    If COL_ID2 <> "" Then COL_URL2 = SAVE_IMAGE_QRCODE(COL_ID2)
                    If COL_ID3 <> "" Then COL_URL3 = SAVE_IMAGE_QRCODE(COL_ID3)
                    If COL_ID4 <> "" Then COL_URL4 = SAVE_IMAGE_QRCODE(COL_ID4)
                    If COL_ID5 <> "" Then COL_URL5 = SAVE_IMAGE_QRCODE(COL_ID5)
                    If COL_ID6 <> "" Then COL_URL6 = SAVE_IMAGE_QRCODE(COL_ID6)


                    If COL_URL1 <> "" Then html1 = getHTML(COL_ID1, COL_DESC1, COL_ONSITE1, COL_TAG1)
                    If COL_URL2 <> "" Then html2 = getHTML(COL_ID2, COL_DESC2, COL_ONSITE2, COL_TAG2)
                    If COL_URL3 <> "" Then html3 = getHTML(COL_ID3, COL_DESC3, COL_ONSITE3, COL_TAG3)
                    If COL_URL4 <> "" Then html4 = getHTML(COL_ID4, COL_DESC4, COL_ONSITE4, COL_TAG4)
                    If COL_URL5 <> "" Then html5 = getHTML(COL_ID5, COL_DESC5, COL_ONSITE5, COL_TAG5)
                    If COL_URL6 <> "" Then html6 = getHTML(COL_ID6, COL_DESC6, COL_ONSITE6, COL_TAG6)

                    html &= "<tr><td>" & html1 & "</td><td>" & html2 & "</td><td>" & html3 & "</td><td>" & html4 & "</td><td>" & html5 & "</td><td>" & html6 & "</td></tr>"
                End If
            End If


            'If size = "L" Then
            '    rowFix += 6
            '    If rowFix >= 18 Then
            '        rowFix = 0
            '        html &= "<tr><td style='height:3.05cm; border:solid 1px white;'></td></tr>"
            '    End If
            'End If


            'Exit For
            'dtCOL.Rows().Add(COL_ID1, COL_ID2, COL_ID3, COL_URL1, COL_URL2, COL_URL3)
        Next

        html &= "</table></div>"

        LOAD_PDF(html, size)





        'gv1.DataSource = dtCOL
        'gv1.DataBind()





        'Dim html_ As String = "<img src='" & host & "/PDF_BIN/qrcodes/01-0000010.png' style='width:200px;' alt='Alternate Text' /> <br /><div>" & host & "/PDF_BIN/qrcodes/01-0000010.png</div>"
        'html1 = "<div style='float:left;width:7cm;height:7cm;text-align:center;border:solid 1px #f7f7f7;'><div style='font-weight:bold;font-size:10pt;'>T.E.S.GROUP</div><img src='qrcodes/01-0000010.png' /><div style='font-weight:bold;font-size:8pt;'>01-0000010</div> <div style='clear:both;'></div>"
        'html_ = "<style>td  { border:solid 1px #e2e2e2; }</style> <table><tr><td>COL1</td><td>COL2</td><td>COL3</td></tr></table>"
        'LOAD_PDF(html1)


    End Sub



    Private Function getHTML(QRCODE_ID As String, DESC As String, ONSITE As String, TAG As String) As String
        Dim host As String = Utilities.host_pdf
        Dim URL As String = host & "/PDF_SMLL/qrcodes/" & QRCODE_ID.Replace("#", "") & ".png"
        Dim html As String = ""
        'html &= "<div style='float:left;width:7cm;height:7cm;text-align:center;border:solid 1px #f7f7f7;'>"
        html &= "<div class='center'>"
        If ONSITE.Trim = "" Then
            html &= "<div class='title-1'>" & TAG & "</div>"
        Else
            html &= "<div class='title-1'>" & TAG & " สาย-<span>" & ONSITE & "</span></div>"
        End If
        html &= "<img src='" & URL & "' />"
        html &= "<div class='detail-1'>QR:&nbsp;" & QRCODE_ID & "</div>"
        html &= "<div class='detail-desc'>*" & DESC & "*</div>"
        html &= "</div>"
        Return html
    End Function



    Private Function SAVE_IMAGE_QRCODE(QRCODE_ID As String) As String
        Dim qrGenerator = New QRCodeGenerator()
        Dim qrCodeData As QRCodeData = qrGenerator.CreateQrCode(QRCODE_ID, QRCodeGenerator.ECCLevel.Q) 'ECCLevel.Q
        Dim qrCode As QRCode = New QRCode(qrCodeData)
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
        Dim URL As String = host & "/pdf_smll/qrcodes/" & QRCODE_ID.Replace("#", "") & ".png"
        Dim SAVETO As String = Utilities.local_pdf & "/pdf_smll/qrcodes/" & QRCODE_ID.Replace("#", "") & ".png"
        ''''qrCodeImage.Save(SAVETO, System.Drawing.Imaging.ImageFormat.Png)

        thumb.Save(SAVETO, System.Drawing.Imaging.ImageFormat.Png)
        Return URL
    End Function

    Private Sub LOAD_PDF(html As String, size As String)
        Dim HTMLContent As String = html 'hidHTML.Value
        Response.Clear()
        Response.ContentType = "application/pdf"
        Response.AddHeader("content-dispositon", "attachment:filename=QRCODE.pdf")
        Response.Cache.SetCacheability(HttpCacheability.NoCache)

        Dim pageSize1 = PageSize.A4
        'If size = "L" Then pageSize1 = PageSize.A4.Rotate()

        Dim sr As New StringReader(HTMLContent)
        'Dim pdfDoc As New Document(PageSize.A4, 0.0F, 0.0F, 0.0F, 0.0F)
        Dim pdfDoc As New Document(pageSize1, 0.0F, 0.0F, 0.0F, 0.0F)

        Dim writer As PdfWriter = PdfWriter.GetInstance(pdfDoc, Response.OutputStream)
        pdfDoc.Open()
        XMLWorkerHelper.GetInstance().ParseXHtml(writer, pdfDoc, sr)
        pdfDoc.Close()
        Response.Write(pdfDoc)
        Response.End()
    End Sub



End Class