Imports System.Data
Public Class WebForm6
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(ByVal sender As Object, ByVal e As System.EventArgs) Handles Me.Load
        If Not IsPostBack Then
            'MsgBox("report1")

            LOAD_DATA()
        End If
    End Sub

    Private Sub LOAD_DATA()
        Dim vHTML As New TEMPLATE_REPOERT01
        Dim HTML As String = "" 'GET_TEMPLATE_REPORT01()

        Dim dt As New DataTable
        dt.Columns.Add("NO")
        dt.Columns.Add("DATE")
        dt.Columns.Add("REF_DOC")
        dt.Columns.Add("TANK_WEIGHT")
        dt.Columns.Add("WASTE_WEIGHT")
        dt.Columns.Add("TOTAL_WEIGHT")
        dt.Columns.Add("NOTE")

        For i = 1 To 305
            dt.Rows.Add()
            dt.Rows(i - 1)("NO") = i
        Next

        Dim COL1 As TEMPLATE_REPOERT01.COLUMN = vHTML.SET_COLUMN("ลำดับ", "NO", "center", "1")
        Dim COL2 As TEMPLATE_REPOERT01.COLUMN = vHTML.SET_COLUMN("วันที่", "DATE", "center", "1")
        Dim COL3 As TEMPLATE_REPOERT01.COLUMN = vHTML.SET_COLUMN("เอกสารอ้างอิง", "REF_DOC", "center", "1")
        Dim COL4 As TEMPLATE_REPOERT01.COLUMN = vHTML.SET_COLUMN("น้ำหนัก<br/>ถัง(กก.)", "TANK_WEIGHT", "right", "1")
        Dim COL5 As TEMPLATE_REPOERT01.COLUMN = vHTML.SET_COLUMN("น้ำหนัก<br/>มูลฝอย(กก.)", "WASTE_WEIGHT", "right", "1")
        Dim COL6 As TEMPLATE_REPOERT01.COLUMN = vHTML.SET_COLUMN("น้ำหนัก<br/>มูลฝอยรวมถัง(กก.)", "TOTAL_WEIGHT", "right", "1")
        Dim COL7 As TEMPLATE_REPOERT01.COLUMN = vHTML.SET_COLUMN("หมายเหตุ", "NOTE", "left", "1")

        Dim TOTALCOL1 As TEMPLATE_REPOERT01.COLUMN = vHTML.SET_COLUMN("รวม", "", "center total", "3")
        Dim TOTALCOL2 As TEMPLATE_REPOERT01.COLUMN = vHTML.SET_COLUMN("", "TANK_WEIGHT", "right total", "1")
        Dim TOTALCOL3 As TEMPLATE_REPOERT01.COLUMN = vHTML.SET_COLUMN("", "WASTE_WEIGHT", "right total", "1")
        Dim TOTALCOL4 As TEMPLATE_REPOERT01.COLUMN = vHTML.SET_COLUMN("", "TOTAL_WEIGHT", "right total", "1")
        Dim TOTALCOL5 As TEMPLATE_REPOERT01.COLUMN = vHTML.SET_COLUMN("", "", "left", "1")


        vHTML.SET_TEMPLATE_FILENAME = "template01\templateREPORT01"
        vHTML.SET_HEAD_TITLE = "โครงการบริหารจัดการมูลฝอยติดเชื้อ (โรงพยาบาล)"
        vHTML.SET_HEAD_TITLE_SUB1 = "ใบตรวจรับน้ำหนักมูลฝอยติดเชื้อ ของ โรงพยาบาลค่ายสมเด็จพระนเรศวรมหาราช"
        vHTML.SET_HEAD_TITLE_SUB2 = "ทดสอบ 123 test "
        vHTML.ADD_COLUMNS = {COL1, COL2, COL3, COL4, COL5, COL6, COL7}
        vHTML.ADD_ROW_TOTAL = {TOTALCOL1, TOTALCOL2, TOTALCOL3, TOTALCOL4, TOTALCOL5}

        vHTML.SET_SIGN1 = "ผู้จัดทำ"
        vHTML.SET_SIGN2 = "ผู้ตรวจสอบ"
        vHTML.SET_LIMIT_ROWS_PER_PAGE = 40
        vHTML.SET_DATATABLE = dt
        HTML = vHTML.GET_HTML()

        Response.Clear()
        Response.ContentType = "text/html"
        Response.Cache.SetCacheability(HttpCacheability.NoCache)
        Response.Write(HTML)
        Response.End()
    End Sub




    Private Structure TEMPLATE_REPOERT01
        Private HTML_VIEW As String
        Private TOTALPAGE As Integer
        Private TH As String

        Private Const _PRINTDATE As String = "@lblTXTPRINTDATE"
        Private Const _PAGEOFPAGES As String = "@lblTXTPAGEOFPAGES"
        Private Const _HEAD_TITLE As String = "@lblTXTHEAD_TITLE_HEAD"
        Private Const _HEAD_TITLE_SUB1 As String = "@lblTXTHEAD_TITLE_SUB1"
        Private Const _HEAD_TITLE_SUB2 As String = "@lblTXTHEAD_TITLE_SUB2"
        Private Const _TABLE_TH As String = "@TH"
        Private Const _TABLE_TD As String = "@TD"
        Private Const _SIGN1 As String = "@lblTXTSIGN1"
        Private Const _SIGN2 As String = "@lblTXTSIGN2"

        Public SET_HEAD_TITLE As String
        Public SET_HEAD_TITLE_SUB1 As String
        Public SET_HEAD_TITLE_SUB2 As String
        Public SET_SIGN1 As String
        Public SET_SIGN2 As String

        Public ADD_COLUMNS As COLUMN()
        Public ADD_ROW_TOTAL As COLUMN()

        Private CURENT_ZOOM As String

        Public SET_TEMPLATE_FILENAME As String
        Public SET_LIMIT_ROWS_PER_PAGE As Integer
        Public SET_DATATABLE As DataTable

        Public Structure COLUMN
            Public DISP As String
            Public FEILD As String
            Public CSS As String
            Public COLSPAN As String
        End Structure
        Public Function SET_COLUMN(TXTDISP As String, FEILD As String, CSS As String, COLSPAN As String) As COLUMN
            Dim COL As New COLUMN
            COL.DISP = TXTDISP
            COL.FEILD = FEILD
            COL.CSS = CSS
            COL.COLSPAN = COLSPAN
            Return COL
        End Function

        Public Function GET_HTML() As String
            If CURENT_ZOOM = "" Then CURENT_ZOOM = "zoom:1.1;"
            HTML_VIEW = GET_TEMPLATE_REPORT(SET_TEMPLATE_FILENAME)
            Return HTML_VIEW
        End Function

        Public Sub SET_ZOOM(ZOOM As Double)
            CURENT_ZOOM = "zoom:" & ZOOM.ToString("0.00")
        End Sub

        Private Function GET_TEMPLATE_REPORT(FileName As String) As String
            CALC_TOTALPAGE()
            GET_TH()
            Dim HTML As String = ""
            Dim PATH_BODY As String = Utilities.GETPATH("..") & "\templates\" & FileName & ".html"
            Dim PATH_SUB As String = Utilities.GETPATH("..") & "\templates\" & FileName & "_SUB.html"

            Dim HTML_BODY As String = Utilities.READFILE(PATH_BODY)
            Dim HTML_SUB As String = Utilities.READFILE(PATH_SUB)

            If SET_HEAD_TITLE_SUB1.Trim = "" Then SET_HEAD_TITLE_SUB2 = "&nbsp;"
            If SET_HEAD_TITLE_SUB2.Trim = "" Then SET_HEAD_TITLE_SUB2 = "&nbsp;"

            For i = 1 To TOTALPAGE
                Dim html_ As String = HTML_SUB
                html_ = html_.Replace(_PRINTDATE, "วันที่พิมพ์: " & Now.ToString("dd/MM/yyyy HH:mm:ss"))
                html_ = html_.Replace(_PAGEOFPAGES, "หน้า: " & i & " / " & TOTALPAGE)
                html_ = html_.Replace(_HEAD_TITLE, SET_HEAD_TITLE)
                html_ = html_.Replace(_HEAD_TITLE_SUB1, SET_HEAD_TITLE_SUB1)
                html_ = html_.Replace(_HEAD_TITLE_SUB2, SET_HEAD_TITLE_SUB2)
                html_ = html_.Replace(_SIGN1, SET_SIGN1)
                html_ = html_.Replace(_SIGN2, SET_SIGN2)
                html_ = html_.Replace(_TABLE_TH, TH)
                html_ = html_.Replace(_TABLE_TD, GET_TD(i))
                HTML &= html_
            Next
            Dim body_ As String = HTML_BODY.Replace("@BODY", HTML)
            Return body_
        End Function
        Private Sub CALC_TOTALPAGE()
            TOTALPAGE = 1
            Dim ROWS As Integer = SET_DATATABLE.Rows.Count
            If ROWS > 0 Then
                For i = SET_LIMIT_ROWS_PER_PAGE To ROWS - 2 Step SET_LIMIT_ROWS_PER_PAGE
                    TOTALPAGE += 1
                Next
            End If
        End Sub
        Private Sub GET_TH()
            TH = ""
            If ADD_COLUMNS.Length > 0 Then
                TH = "<tr>"
                For c = 0 To ADD_COLUMNS.Count - 1
                    TH &= "<th>" & ADD_COLUMNS(c).DISP.Trim & "</th>"
                Next
                TH &= "</tr>"
            End If
        End Sub
        Private Function GET_TD(iPAGE As Byte) As String
            Dim TD As String = ""
            Dim dt As DataTable = SET_DATATABLE
            If ADD_COLUMNS.Length > 0 Then
                Dim StopRow As Integer = iPAGE * SET_LIMIT_ROWS_PER_PAGE
                Dim StartRow As Integer = StopRow - SET_LIMIT_ROWS_PER_PAGE
                If StopRow > dt.Rows.Count Then StopRow = dt.Rows.Count

                For r = StartRow To StopRow - 1
                    TD &= "<tr>"
                    For c = 0 To ADD_COLUMNS.Length - 1
                        Dim FEILD As String = ADD_COLUMNS(c).FEILD
                        Dim CSS As String = ADD_COLUMNS(c).CSS
                        Dim COLSPAN As String = ADD_COLUMNS(c).COLSPAN
                        TD &= "<td colspan='" & COLSPAN & "' class='" & CSS & "'>" & dt.Rows(r)(FEILD) & "</td>"
                    Next
                    TD &= "</tr>"
                Next

                If ADD_ROW_TOTAL.Length > 0 And StopRow = dt.Rows.Count Then
                    Dim TMP As String = "<tr>"
                    For i = 0 To ADD_ROW_TOTAL.Length - 1
                        Dim colspan As String = ADD_ROW_TOTAL(i).COLSPAN
                        Dim disp As String = ADD_ROW_TOTAL(i).DISP
                        Dim css As String = ADD_ROW_TOTAL(i).CSS
                        Dim feild As String = ADD_ROW_TOTAL(i).FEILD
                        Dim data As String = disp
                        If feild <> "" Then data = GET_TOTAL(feild).ToString("#,##0.00")
                        TMP &= "<td colspan='@COLSPAN' class='@CSS'>@DATA</td>"
                        TMP = TMP.Replace("@COLSPAN", colspan)
                        TMP = TMP.Replace("@DATA", data)
                        TMP = TMP.Replace("@CSS", css)
                    Next
                    TMP &= "</tr>"
                    TD &= TMP
                End If
            End If
            Return TD
        End Function
        Private Function GET_TOTAL(FEILD As String) As Double
            Dim TOTAL As Double = 0
            Dim dt As DataTable = SET_DATATABLE
            For i = 0 To dt.Rows.Count - 1
                TOTAL += CDbl("0" & dt.Rows(i)(FEILD))
            Next
            Return TOTAL
        End Function


    End Structure


End Class
