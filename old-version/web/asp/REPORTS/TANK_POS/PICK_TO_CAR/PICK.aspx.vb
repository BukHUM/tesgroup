Imports System.Data

Partial Class REPORTS_TANK_POS_PICK_TO_CAR_PICK
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            LOAD_DATA()
        End If
    End Sub

    Private Sub LOAD_DATA()
        Dim PATH As String = Server.MapPath(".") & "\SQL.txt"
        Dim SQL As String = Utilities.READFILE(PATH)
        SQL = REPL_PARAMS(SQL)
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        gv1.DataSource = dt
        gv1.DataBind()
    End Sub

    Private Function REPL_PARAMS(SQL As String) As String
        Dim DOCNO As String = Session("no") & ""
        If DOCNO = "" Then DOCNO = Session("doc") & ""
        Dim FDATE As String = Session("fd") & ""
        Dim TDATE As String = Session("td") & ""
        Dim HOSID As String = Session("hs") & ""
        Dim FACID As String = Session("fc") & ""
        Dim DVID As String = Session("dv") & ""
        Dim WKID As String = Session("wk") & ""
        Dim ZONEID As String = Session("zn") & ""
        Dim CARID As String = Session("cr") & ""


        If FDATE <> "" Then SQL = SQL.Replace("--@docdate", "").Replace("@FDATE", FDATE).Replace("@TDATE", TDATE) : lblWHERE.Text &= "ระหว่างวันที่ " & ClassREPORT.conDATE(FDATE) & " ถึงวันที่ " & ClassREPORT.conDATE(TDATE) & " "
        If DOCNO <> "" Then SQL = SQL.Replace("--@docno", "").Replace("@docno", DOCNO) : lblWHERE.Text &= " ตามเลขที่บันทึก " & DOCNO
        If HOSID <> "" Then SQL = SQL.Replace("--@hosid", "").Replace("@hosid", HOSID) : lblWHERE.Text &= " ตามโรงพยาบาล "
        If ZONEID <> "" Then SQL = SQL.Replace("--@zoneid", "").Replace("@zoneid", ZONEID) : lblWHERE.Text &= " ตามสาย " & ZONEID
        If FACID <> "" Then SQL = SQL.Replace("--@facid", "").Replace("@facid", FACID) : lblWHERE.Text &= " ตามศูยน์กำจัดมูลฝอย " & ClassREPORT.findFAC(FACID)
        If DVID <> "" Then SQL = SQL.Replace("--@dvid", "").Replace("@dvid", DVID) : lblWHERE.Text &= " ตามพนักงานขับรถ " & ClassREPORT.findUSER(DVID)
        If WKID <> "" Then SQL = SQL.Replace("--@wkid", "").Replace("@wkid", WKID) : lblWHERE.Text &= " ตามพนักงานเก็บขน " & ClassREPORT.findUSER(WKID)
        If CARID <> "" Then SQL = SQL.Replace("--@crid", "").Replace("@crid", CARID) : lblWHERE.Text &= " ตามทะเบียนรถ " & ClassREPORT.findCAR(CARID)


        Return SQL
    End Function
End Class
