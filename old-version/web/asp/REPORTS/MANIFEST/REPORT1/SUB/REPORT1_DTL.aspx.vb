Imports System.Data

Partial Class REPORTS_MANIFEST_REPORT1_SUB_REPORT1_DTL
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            lblWHERE.Text = ""
            LOAD_DATA()
        End If
    End Sub

    Private Sub LOAD_DATA()
        Dim PATH As String = Server.MapPath(".") & "\SQL.txt"
        Dim SQL As String = Utilities.READFILE(PATH)
        SQL = REPL_PARAMS(SQL)
        If SQL = "" Then Exit Sub

        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        For i = 0 To dt.Rows.Count - 1
            dt.Rows(i)("NO") = i + 1
        Next

        gv1.DataSource = TOTAL_WEIGHT(dt)
        gv1.DataBind()

        Dim r As Integer = dt.Rows.Count - 1
        gv1.Rows(r).Cells(3).Text = "รวมน้ำหนัก "
        For c = 0 To gv1.Rows(r).Cells.Count - 1
            gv1.Rows(r).Cells(c).CssClass = "no-boder"
            If gv1.Rows(r).Cells(c).Text.Replace("&nbsp;", "") <> "" Then gv1.Rows(r).Cells(c).CssClass = "no-boder total text-right"
        Next
    End Sub

    Private Function REPL_PARAMS(SQL As String) As String
        Dim INDX As String = (Request.QueryString("indx") & "")
        If INDX = "" Then Return "" : Exit Function

        Dim dt As DataTable = Session("REPORT1_dt")
        dt = dt.DefaultView.ToTable
        Dim i As Integer = Val(INDX)
        Dim HOSPITAL_ID As String = dt.Rows(i)("HOSPITAL_ID") & ""
        Dim HOSPITAL_NAME As String = dt.Rows(i)("HOSPITAL_NAME") & ""



        Dim PARAMS As New ClassREPORT.Params
        PARAMS = Session("REPORT1_PARAMS")
        Dim DOCNO As String = PARAMS.DOCNO
        Dim FDATE As String = PARAMS.FDATE
        Dim TDATE As String = PARAMS.TDATE
        Dim HOSID As String = HOSPITAL_ID
        Dim FACID As String = PARAMS.FACID
        Dim DVID As String = PARAMS.DVID
        Dim WKID As String = PARAMS.WKID
        Dim ZONEID As String = PARAMS.ZONEID
        Dim CARID As String = PARAMS.CARID

        lblWHERE.Text = "การแสดงข้อมูล"

        If FDATE <> "" Then SQL = SQL.Replace("--@docdate", "").Replace("@FDATE", FDATE).Replace("@TDATE", TDATE) : lblWHERE.Text &= "ระหว่างวันที่ " & ClassREPORT.conDATE(FDATE) & " ถึงวันที่ " & ClassREPORT.conDATE(TDATE) & " "
        If DOCNO <> "" Then SQL = SQL.Replace("--@docno", "").Replace("@docno", DOCNO) : lblWHERE.Text &= " ตามเลขที่บันทึก " & DOCNO
        If HOSID <> "" Then SQL = SQL.Replace("--@hosid", "").Replace("@hosid", HOSID)
        If ZONEID <> "" Then SQL = SQL.Replace("--@zoneid", "").Replace("@zoneid", ZONEID) : lblWHERE.Text &= " ตามสาย " & ZONEID
        If FACID <> "" Then SQL = SQL.Replace("--@facid", "").Replace("@facid", FACID) : lblWHERE.Text &= " ตามศูยน์กำจัดมูลฝอย " & ClassREPORT.findFAC(FACID)
        If DVID <> "" Then SQL = SQL.Replace("--@dvid", "").Replace("@dvid", DVID) : lblWHERE.Text &= " ตามพนักงานขับรถ " & ClassREPORT.findUSER(DVID)
        If WKID <> "" Then SQL = SQL.Replace("--@wkid", "").Replace("@wkid", WKID) : lblWHERE.Text &= " ตามพนักงานเก็บขน " & ClassREPORT.findUSER(WKID)
        If CARID <> "" Then SQL = SQL.Replace("--@carid", "").Replace("@carid", CARID) : lblWHERE.Text &= " ตามทะเบียนรถ " & ClassREPORT.findCAR(CARID)

        lblWHERE.Text = Session("REPORT1_lblWHERE") & ""
        If lblWHERE.Text <> "" Then lblWHERE.Text &= "</br>(" & HOSPITAL_NAME & ")"
        Return SQL
    End Function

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
                Dim DOCNO As String = Val(e.Row.Cells(2).Text)
                e.Row.CssClass = "row-act"
                e.Row.Attributes.Add("onclick", "openSubReport(" & DOCNO & ");")
            End If
        End If
    End Sub
End Class


