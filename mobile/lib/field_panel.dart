import 'package:flutter/material.dart';
import 'api.dart';
import 'field_client.dart';
import 'patrol.dart';
import 'l10n.dart';
import 'theme.dart';

class FieldPanel extends StatelessWidget{
  final FieldClient client;
  const FieldPanel({super.key,required this.client});
  @override Widget build(BuildContext context)=>ListenableBuilder(listenable:client,builder:(context,_){
    return Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
      if(client.settings['patrol_enabled']==true)Card(child:ListTile(contentPadding:const EdgeInsets.all(14),
        leading:const IconTile(Icons.security,size:50,color:Corporate.blue),
        title:Text(tr(context,'Patroli keselamatan','Safety patrol'),style:const TextStyle(fontWeight:FontWeight.w800)),
        subtitle:Text(tr(context,'Rute, QR, GPS dan bukti foto','Route, QR, GPS and photo evidence')),
        trailing:const Icon(Icons.chevron_right),onTap:()=>Navigator.push(context,MaterialPageRoute(builder:(_)=>PatrolPage(session:client.session))))),
      Card(child:ListTile(
        leading:const IconTile(Icons.notifications_active_outlined),title:Text(tr(context,'Notifikasi','Notifications')),
        subtitle:Text(client.registered?tr(context,'Push aktif','Push active'):tr(context,'Buka kotak masuk & pengaturan','Open inbox & settings')),
        trailing:const Icon(Icons.chevron_right),onTap:()=>Navigator.push(context,MaterialPageRoute(builder:(_)=>FieldInbox(client:client))))),
      if(client.error!=null)TextButton.icon(onPressed:client.refresh,icon:const Icon(Icons.refresh),label:Text(tr(context,'Muat fitur lapangan','Reload field features'))),
    ]);
  });
}
class ScrollingAnnouncement extends StatefulWidget{
  final String text;
  const ScrollingAnnouncement({super.key,required this.text});
  @override State<ScrollingAnnouncement> createState()=>_ScrollingAnnouncementState();
}
class _ScrollingAnnouncementState extends State<ScrollingAnnouncement> with SingleTickerProviderStateMixin{
  late final AnimationController controller=AnimationController(vsync:this,duration:const Duration(seconds:14));
  @override void initState(){super.initState();controller.repeat();}
  @override void dispose(){controller.dispose();super.dispose();}
  @override Widget build(BuildContext context){
    final style=const TextStyle(color:Corporate.navy,fontWeight:FontWeight.w600);
    return Semantics(label:widget.text,button:true,child:InkWell(
      borderRadius:BorderRadius.circular(12),
      onTap:()=>showDialog<void>(context:context,builder:(c)=>AlertDialog(title:Text(tr(c,'Pengumuman','Announcement')),content:Text(widget.text),
        actions:[TextButton(onPressed:()=>Navigator.pop(c),child:Text(tr(c,'Tutup','Close')))])),
      child:Container(padding:const EdgeInsets.all(12),decoration:BoxDecoration(color:const Color(0xffeaf2ff),borderRadius:BorderRadius.circular(12)),
        child:Row(children:[const Icon(Icons.campaign,color:Corporate.blue),const SizedBox(width:10),Expanded(child:LayoutBuilder(builder:(context,limits){
          final painter=TextPainter(text:TextSpan(text:widget.text,style:style),textDirection:Directionality.of(context),maxLines:1)..layout();
          final width=painter.width+4,height=painter.height+4;painter.dispose();
          if(width<=limits.maxWidth||MediaQuery.disableAnimationsOf(context))return Text(widget.text,maxLines:1,overflow:TextOverflow.ellipsis,style:style);
          return ExcludeSemantics(child:SizedBox(height:height,child:AnimatedBuilder(animation:controller,builder:(_,child)=>Stack(clipBehavior:Clip.hardEdge,children:[
            Positioned(left:-controller.value*(width+24),top:0,width:width,child:child!),
            Positioned(left:width+24-controller.value*(width+24),top:0,width:width,child:Text(widget.text,maxLines:1,style:style)),
          ]),child:Text(widget.text,maxLines:1,style:style))));
        }))]))));
  }
}
class FieldInbox extends StatefulWidget{
  final FieldClient client;const FieldInbox({super.key,required this.client});
  @override State<FieldInbox> createState()=>_FieldInboxState();
}
class _FieldInboxState extends State<FieldInbox>{
  List<Json> items=[];bool loading=false;Object? error;
  @override void initState(){super.initState();load();}
  Future<void> load()async{
    if(loading)return;setState((){loading=true;error=null;});
    try{final data=await widget.client.session.api.data('GET','${widget.client.path}/inbox');if(mounted)setState(()=>items=objects(data['items']));}
    catch(e){if(mounted)setState(()=>error=e);}finally{if(mounted)setState(()=>loading=false);}
  }
  @override Widget build(BuildContext context)=>Scaffold(appBar:AppBar(title:Text(tr(context,'Notifikasi','Notifications'))),body:RefreshIndicator(onRefresh:load,child:ListView(
    physics:const AlwaysScrollableScrollPhysics(),padding:const EdgeInsets.all(16),children:[
      ListenableBuilder(listenable:widget.client,builder:(context,_){
        final c=widget.client;
        return Card(child:Padding(padding:const EdgeInsets.all(14),child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
          Text(tr(context,'Push notification Android','Android push notifications'),style:Theme.of(context).textTheme.titleMedium),
          Text(c.registered?tr(context,'Terdaftar pada server','Registered with server'):tr(context,'Izinkan perangkat menerima pengingat umum.','Allow this device to receive generic reminders.')),
          Text(c.settings['announcement_enabled']==true?tr(context,'Marquee aktif untuk tenant ini.','Marquee active for this tenant.'):tr(context,'Marquee belum aktif atau pengaturan belum dimuat.','Marquee disabled or settings not loaded.')),
          TextButton.icon(onPressed:c.loading?null:c.refresh,icon:const Icon(Icons.sync),label:Text(tr(context,'Muat ulang konfigurasi','Refresh configuration'))),
          if(c.error!=null)ErrorNotice(message(context,c.error!),code:diagnosticCode(c.error!)),
          if(c.settings['push_enabled']==true&&c.settings['push_configured']==false)Text(tr(context,'FCM server belum dikonfigurasi dengan benar.','Server FCM configuration is incomplete.')),
          if(c.pushError!=null)ErrorNotice(message(context,c.pushError!),code:diagnosticCode(c.pushError!)),
          if(c.settings['push_enabled']==true)FilledButton.icon(onPressed:c.pushBusy?null:()=>c.activate(),icon:const Icon(Icons.notifications_active),label:Text(tr(context,'Aktifkan / sinkronkan push','Enable / sync push')))
          else Text(tr(context,'Push belum aktif pada backend.','Push is not enabled on the backend.')),
          if(c.registered)OutlinedButton.icon(onPressed:c.pushBusy?null:()async{
            final ok=await c.testPush();
            if(context.mounted&&ok)ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(tr(context,'FCM menerima uji kirim. Periksa notifikasi perangkat.','FCM accepted the test. Check your device notifications.'))));
          },icon:const Icon(Icons.send),label:Text(tr(context,'Kirim notifikasi uji','Send test notification'))),
          if(c.enabled)OutlinedButton(onPressed:c.pushBusy?null:c.deactivate,child:Text(tr(context,'Nonaktifkan push','Disable push'))),
        ])));
      }),
      if(loading)const LinearProgressIndicator(),
      if(error!=null)ErrorNotice(message(context,error!),code:diagnosticCode(error!)),
      if(items.isEmpty&&!loading&&error==null)Text(tr(context,'Tidak ada pengingat aktif.','No active reminders.')),
      for(final item in items)Card(child:ListTile(leading:const IconTile(Icons.notifications_outlined),title:Text(string(item['label'])),
        subtitle:Text('${string(item['reference'])} · ${string(item['due_at'])}'))),
    ])));
}
