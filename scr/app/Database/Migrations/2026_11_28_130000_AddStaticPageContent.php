<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStaticPageContent extends Migration
{
    public function up()
    {
        foreach ($this->db->getFieldData('system_configs') as $field) {
            if ($field->name === 'config_value' && strtolower($field->type) !== 'text') {
                $this->forge->modifyColumn('system_configs', [
                    'config_value' => [
                        'type' => 'TEXT',
                        'null' => false,
                    ],
                ]);
                break;
            }
        }

        $pages = [
            'page_about' => [
                'description' => 'Nội dung trang Giới thiệu',
                'content' => '<h2>Hành trình hình thành</h2><p>Sân Cầu Lông Minh Thu được thành lập từ mong muốn tạo nên một không gian thể thao gần gũi, nơi mọi người có thể rèn luyện sức khỏe và kết nối qua niềm yêu thích cầu lông. Từ những ngày đầu phục vụ cộng đồng địa phương, cơ sở luôn lắng nghe góp ý của khách để từng bước hoàn thiện chất lượng sân và dịch vụ.</p><h2>Cơ sở vật chất</h2><p>Hệ thống có các sân trong nhà và ngoài trời, được bố trí thông thoáng, bảo đảm khu vực thi đấu gọn gàng và thuận tiện. Khách có thể xem lịch trống, lựa chọn khung giờ và đặt sân trực tuyến. Dụng cụ cùng một số dịch vụ hỗ trợ được cung cấp tùy tình trạng sẵn có tại quầy.</p><h2>Cam kết chất lượng</h2><p>Minh Thu chú trọng vệ sinh, bảo trì sân định kỳ và hỗ trợ khách trong suốt thời gian hoạt động. Chúng tôi hướng đến mức giá rõ ràng, thông tin đặt sân minh bạch và cách phục vụ thân thiện. Dù bạn mới tập chơi hay đã tham gia thường xuyên, đội ngũ luôn mong muốn mang lại trải nghiệm an toàn, thoải mái và đáng tin cậy cho mỗi buổi vận động.</p>',
            ],
            'page_policies' => [
                'description' => 'Nội dung trang Chính sách',
                'content' => '<h2>Đặt sân và thanh toán</h2><p>Khách chọn sân, ngày và khung giờ còn trống trên lịch trực tuyến, sau đó kiểm tra lại thông tin trước khi gửi yêu cầu. Thời gian giữ chỗ được hiển thị trong đơn; vui lòng thanh toán khoản đặt cọc theo hướng dẫn để nhân viên xác nhận. Có thể thanh toán tại quầy hoặc chuyển khoản theo thông tin của cơ sở. Khi chuyển khoản, hãy ghi đúng mã đơn và báo cho nhân viên để đối chiếu. Đơn chỉ được xem là xác nhận khi trạng thái được cập nhật trên hệ thống.</p><h2>Hủy sân và hoàn tiền</h2><p>Để cơ sở có thể sắp xếp lịch cho khách khác, vui lòng hủy sớm nếu thay đổi kế hoạch. Đơn hủy trước giờ chơi từ 24 giờ trở lên được hoàn 100% khoản đủ điều kiện hoàn. Đơn hủy trong vòng 24 giờ trước giờ chơi được hoàn 50% khoản đủ điều kiện. Khi giờ chơi đã bắt đầu hoặc khách không đến, mức hoàn là 0%. Số tiền thực tế được tính theo khoản đã thu và thông tin hiện trên màn hình xác nhận hủy; hãy kiểm tra kỹ trước khi đồng ý.</p><h2>Quy định sử dụng sân</h2><ul><li>Đến đúng khung giờ đã đặt và làm theo hướng dẫn của nhân viên.</li><li>Mang giày phù hợp, giữ vệ sinh và bảo quản tài sản, trang thiết bị của cơ sở.</li><li>Không hút thuốc, sử dụng đồ uống có cồn hoặc gây ảnh hưởng đến người chơi khác.</li><li>Báo nhân viên khi phát hiện hư hỏng, sự cố hoặc cần hỗ trợ.</li></ul><h2>Dịch vụ đi kèm</h2><p>Vợt, cầu và các dịch vụ hỗ trợ có thể được cung cấp tại quầy tùy số lượng thực tế. Phí dịch vụ, nếu có, sẽ được thông báo trước khi sử dụng. Cơ sở có thể điều chỉnh lịch hoặc tạm ngưng sân để bảo trì; nhân viên sẽ hướng dẫn khách xử lý đơn liên quan.</p>',
            ],
        ];

        foreach ($pages as $key => $page) {
            $exists = $this->db->table('system_configs')
                ->where('config_key', $key)
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('system_configs')->insert([
                    'config_key' => $key,
                    'config_value' => $page['content'],
                    'description' => $page['description'],
                ]);
            }
        }
    }

    public function down()
    {
    }
}
