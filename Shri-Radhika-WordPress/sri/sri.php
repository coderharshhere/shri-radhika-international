<?php
/*
Plugin Name: Shri Radhika International – Export Catalogue
Version: 1.0
*/
defined('ABSPATH') || exit;
register_activation_hook(__FILE__,function(){
 if(!current_user_can('manage_options') || !defined('ELEMENTOR_VERSION')) wp_die('Activate Elementor first.');
 foreach(json_decode(file_get_contents(__DIR__.'/pages.json'),true) as $slug=>$page){
  if(get_page_by_path($slug)) continue;
  $content=str_replace(['SRI_ASSETS','SRI_ENDPOINT'],[untrailingslashit(plugin_dir_url(__FILE__)),rest_url('sri/v1/rfq')],$page[1]);
  $id=wp_insert_post(['post_type'=>'page','post_status'=>'draft','post_title'=>$page[0],'post_name'=>$slug]);
  if(!$id)continue;
  $widget=['id'=>'ea34001','elType'=>'widget','widgetType'=>'html','settings'=>['html'=>$content],'elements'=>[]];
  $container=['id'=>'ea34002','elType'=>'container','settings'=>['content_width'=>'full','padding'=>['unit'=>'px','top'=>'0','bottom'=>'0','left'=>'0','right'=>'0','isLinked'=>true]],'elements'=>[$widget]];
  update_post_meta($id,'_elementor_data',wp_slash(wp_json_encode([$container])));
  update_post_meta($id,'_elementor_edit_mode','builder');
  update_post_meta($id,'_elementor_version',ELEMENTOR_VERSION);
  update_post_meta($id,'_wp_page_template','elementor_canvas');
 }
});
add_action('init',function(){
 register_post_type('sri_lead',['label'=>'Export enquiries','public'=>false,'show_ui'=>true,'supports'=>['title','editor'],'capabilities'=>array_fill_keys(['edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','edit_private_posts','edit_published_posts'],'manage_options'),'map_meta_cap'=>false]);
});
add_action('rest_api_init',function(){
 register_rest_route('sri/v1','/rfq',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>'sri_receive']);
});
function sri_receive($r){
 $bad=new WP_Error('invalid','Check your details.',['status'=>400]);
 if($r['website']||!$r['consent']||!is_email($r['f3']))return $bad;
 $key='sri_'.md5(($_SERVER['REMOTE_ADDR']??''));
 if(get_transient($key))return new WP_Error('busy','Please wait.',['status'=>429]);
 $data=[];
 foreach(['Buyer','Company','Country','Email','Phone','Product','Quantity','Packaging','Port','Notes'] as $i=>$name){
  $v=sanitize_textarea_field($r['f'.$i]??'');
  if(($i<9&&$v==='')||strlen($v)>6000)return $bad;
  $data[$name]=$v;
 }
 set_transient($key,1,30);
 $data['Priority suggestion']=preg_match('/[0-9]/',$data['Quantity'])&&strtolower($data['Port'])!=='to discuss'?'Review first':'Clarify details';
 $body='';
 foreach($data as $k=>$v)$body.=$k.' - '.$v."\n";
 $id=wp_insert_post(['post_type'=>'sri_lead','post_status'=>'private','post_title'=>wp_slash($data['Company'].' / '.$data['Product']),'post_content'=>wp_slash($body)]);
 if(!$id)return new WP_Error('save','Unable to save.',['status'=>500]);
 wp_mail(get_option('admin_email'),'New export enquiry #'.$id,admin_url('post.php?post='.$id.'&action=edit'));
 wp_mail($data['Email'],'Shri Radhika International enquiry #'.$id,'Thank you for your enquiry. Our team will review your request. This receipt is not a commercial quotation.');
 wp_schedule_single_event(time()+2*DAY_IN_SECONDS,'sri_follow',[$id]);
 if(defined('SRI_MAKE_URL') && strpos(SRI_MAKE_URL,'https://')===0){
  $data['Reference']=$id;
  $response=wp_safe_remote_post(SRI_MAKE_URL,['body'=>wp_json_encode($data),'headers'=>['Content-Type'=>'application/json'],'timeout'=>5,'redirection'=>0]);
  if(is_wp_error($response)||wp_remote_retrieve_response_code($response)>=300)wp_mail(get_option('admin_email'),'CRM sync needs review #'.$id,'Check the saved enquiry and Make history.');
 }
 return ['id'=>$id];
}
add_action('sri_follow',function($id){
 if(get_post_status($id)==='private')wp_mail(get_option('admin_email'),'Review follow-up for enquiry #'.$id,'Check for any outstanding reply before contacting the buyer.');
});
