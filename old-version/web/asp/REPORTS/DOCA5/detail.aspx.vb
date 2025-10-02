Imports System.Data

Partial Class REPORTS_DOCA5_detail
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            lblHOS.Text = ""
            lblWHERE.Text = ""
            LOAD_DATA()
        End If
    End Sub

    Private Sub LOAD_DATA()
        'Dim DOCNO As String = Request.QueryString("no") & ""
        'Dim FDATE As String = Request.QueryString("fd") & ""
        'Dim TDATE As String = Request.QueryString("td") & ""
        'Dim HOSID As String = Request.QueryString("hs") & ""
        'Dim FACID As String = Request.QueryString("fc") & ""
        'Dim DVID As String = Request.QueryString("dv") & ""
        'Dim WKID As String = Request.QueryString("wk") & ""
        'Dim ZONEID As String = Request.QueryString("zn") & ""

        Dim PATH As String = Server.MapPath(".") & "\SQL_DETAIL.txt"
        Dim SQL As String = Utilities.READFILE(PATH)
        SQL = REPL_PARAMS(SQL)
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        For i = 0 To dt.Rows.Count - 1
            dt.Rows(i)("NO") = i + 1
        Next
        gv1.DataSource = TOTAL_WEIGHT(dt)
        gv1.DataBind()

        Dim r As Integer = dt.Rows.Count - 1
        If r > 0 Then lblHOS.Text = dt.Rows(0)("HOSPITAL_NAME") & ""
        gv1.Rows(r).Cells(2).Text = "รวมน้ำหนัก"
        Dim c As Integer = 0
        For c = 0 To gv1.Rows(r).Cells.Count - 1
            gv1.Rows(r).Cells(c).CssClass = "no-border"
            If gv1.Rows(r).Cells(c).Text.Replace("&nbsp;", "").Trim <> "" Then gv1.Rows(r).Cells(c).CssClass = "no-border total text-right"
        Next
        gv1.Rows(r).Cells(c - 1).CssClass = "HIDE"
    End Sub

    Private Function REPL_PARAMS(SQL As String) As String
        Dim DOCNO As String = Request.QueryString("no") & ""
        If DOCNO = "" Then DOCNO = Request.QueryString("doc") & ""
        Dim FDATE As String = Request.QueryString("fd") & ""
        Dim TDATE As String = Request.QueryString("td") & ""
        Dim HOSID As String = Request.QueryString("hs") & ""
        Dim FACID As String = Request.QueryString("fc") & ""
        Dim DVID As String = Request.QueryString("dv") & ""
        Dim WKID As String = Request.QueryString("wk") & ""
        Dim ZONEID As String = Request.QueryString("zn") & ""

        lblWHERE.Text = "การแสดงข้อมูล"

        If FDATE <> "" Then SQL = SQL.Replace("--@docdate", "").Replace("@FDATE", FDATE).Replace("@TDATE", TDATE) : lblWHERE.Text &= "ระหว่างวันที่ " & ClassREPORT.conDATE(FDATE) & " ถึงวันที่ " & ClassREPORT.conDATE(TDATE) & " "
        If DOCNO <> "" Then SQL = SQL.Replace("--@docno", "").Replace("@docno", DOCNO) : lblWHERE.Text &= " ตามเลขที่บันทึก " & DOCNO
        If HOSID <> "" Then SQL = SQL.Replace("--@hosid", "").Replace("@hosid", HOSID)
        If ZONEID <> "" Then SQL = SQL.Replace("--@zoneid", "").Replace("@zoneid", ZONEID) : lblWHERE.Text &= " ตามสาย " & ZONEID
        If FACID <> "" Then SQL = SQL.Replace("--@facid", "").Replace("@facid", FACID) : lblWHERE.Text &= " ตามศูยน์กำจัดมูลฝอย " & ClassREPORT.findFAC(FACID)
        If DVID <> "" Then SQL = SQL.Replace("--@dvid", "").Replace("@dvid", DVID) : lblWHERE.Text &= " ตามพนักงานขับรถ " & ClassREPORT.findUSER(DVID)
        If WKID <> "" Then SQL = SQL.Replace("--@wkid", "").Replace("@wkid", WKID) : lblWHERE.Text &= " ตามพนักงานเก็บขน " & ClassREPORT.findUSER(WKID)

        Return SQL
    End Function

    'Private Function findFAC(ID As String) As String
    '    Dim NAME As String = ""
    '    Dim SQL As String = "select full_name from tb_factory where inactive = 0 and id = " & ID
    '    Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
    '    If dt.Rows.Count > 0 Then NAME = dt.Rows(0)(0) & ""
    '    Return NAME
    'End Function
    'Private Function findUSER(ID As String) As String
    '    Dim NAME As String = ""
    '    Dim SQL As String = "select full_name from tb_user where inactive = 0 and id = " & ID
    '    Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
    '    If dt.Rows.Count > 0 Then NAME = dt.Rows(0)(0) & ""
    '    Return NAME
    'End Function

    'Private Function conDATE(txt As String) As String
    '    Dim strDATE As String = txt
    '    Dim arr As String() = txt.Split("-")
    '    If arr.Length = 3 Then
    '        strDATE = arr(2) & "/" & arr(1) & "/" & arr(0)
    '    End If
    '    Return strDATE
    'End Function

    Private Function TOTAL_WEIGHT(dt As DataTable) As DataTable
        Dim ROWS As Integer = dt.Rows.Count - 1
        dt.Rows.Add()
        Dim r As Integer = ROWS + 1
        dt.Rows(r)("TANK_WEIGHT") = 0
        dt.Rows(r)("WASTE_WEIGHT") = 0
        dt.Rows(r)("TANK_WASTE_WEIGHT") = 0
        For i = 0 To ROWS
            dt.Rows(r)("TANK_WEIGHT") = CDbl(dt.Rows(r)("TANK_WEIGHT")) + CDbl(dt.Rows(i)("TANK_WEIGHT"))
            dt.Rows(r)("WASTE_WEIGHT") = CDbl(dt.Rows(r)("WASTE_WEIGHT")) + CDbl(dt.Rows(i)("WASTE_WEIGHT"))
            dt.Rows(r)("TANK_WASTE_WEIGHT") = CDbl(dt.Rows(r)("TANK_WASTE_WEIGHT")) + CDbl(dt.Rows(i)("TANK_WASTE_WEIGHT"))
        Next
        dt.Rows(r)("TANK_WEIGHT") = CDbl(dt.Rows(r)("TANK_WEIGHT")).ToString("#,##0.00")
        dt.Rows(r)("WASTE_WEIGHT") = CDbl(dt.Rows(r)("WASTE_WEIGHT")).ToString("#,##0.00")
        dt.Rows(r)("TANK_WASTE_WEIGHT") = CDbl(dt.Rows(r)("TANK_WASTE_WEIGHT")).ToString("#,##0.00")
        Return dt
    End Function


    Protected Sub gv1_RowDataBound(sender As Object, e As GridViewRowEventArgs) Handles gv1.RowDataBound
        If e.Row.RowIndex >= 0 Then
            If e.Row.Cells(0).Text.Replace("&nbsp;", "").Trim <> "" Then
                e.Row.CssClass = "row-act"
                e.Row.Attributes.Add("onclick", "openSubReport(" & e.Row.Cells(7).Text & ");")
            End If
        End If
    End Sub
End Class
